<?php

namespace App\Services\Billing;

use App\Models\PaymentRecord;
use App\Models\PaymentRefund;
use App\Models\User;
use App\Services\ActivityRecorder;
use App\Services\Payments\PaymentRecorder;
use Brick\Math\BigDecimal;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Refunds: requested by one person, approved by another (a super admin for a large
 * amount, see RefundLimit), then paid. The payment
 * row is locked at every step, so refunds can never exceed the money received.
 */
class RefundDesk
{
    public function __construct(private ActivityRecorder $activity, private PaymentRecorder $payments, private RefundLimit $limit) {}

    /**
     * @param  array{amount: string, reason: string, method: string}  $data
     *
     * @throws ValidationException when the payment is not verified or too little is left
     */
    public function request(PaymentRecord $payment, array $data, User $actor): PaymentRefund
    {
        return DB::transaction(function () use ($payment, $data, $actor): PaymentRefund {
            $locked = PaymentRecord::query()->lockForUpdate()->findOrFail($payment->getKey());
            if ($locked->status !== PaymentRecord::STATUS_VERIFIED) {
                throw ValidationException::withMessages(['amount' => __('Only a verified payment can be refunded.')]);
            }
            $amount = Money::of($data['amount']);
            $left = self::refundable($locked);
            if (! $amount->isPositive() || $amount->isGreaterThan($left)) {
                throw ValidationException::withMessages(['amount' => __('At most :amount can still be refunded for this payment.', ['amount' => Money::format($left, $locked->currency)])]);
            }

            $refund = PaymentRefund::query()->create([
                'reference' => 'EGH-RF-'.Str::upper(Str::random(10)),
                'payment_record_id' => $locked->getKey(),
                'amount' => (string) $amount,
                'currency' => $locked->currency,
                'reason' => $data['reason'],
                'method' => $data['method'],
                'status' => PaymentRefund::REQUESTED,
                'requested_by_user_id' => $actor->getKey(),
            ]);
            $this->log($actor, 'requested', $refund);

            return $refund;
        }, 3);
    }

    /**
     * @throws ValidationException when the requester reviews their own request
     */
    public function review(PaymentRefund $refund, bool $approve, ?string $note, User $actor): PaymentRefund
    {
        if ((int) $refund->requested_by_user_id === (int) $actor->getKey()) {
            throw ValidationException::withMessages(['status' => __('A refund must be approved by someone other than the person who requested it.')]);
        }
        if (! $approve && blank($note)) {
            throw ValidationException::withMessages(['review_note' => __('Give a reason for rejecting this refund.')]);
        }

        return $this->change($refund, function (PaymentRefund $refund) use ($approve, $note, $actor): void {
            // An approved refund that was never paid can still be stopped.
            $open = $approve ? [PaymentRefund::REQUESTED] : [PaymentRefund::REQUESTED, PaymentRefund::APPROVED];
            if (! in_array($refund->status, $open, true)) {
                throw ValidationException::withMessages(['status' => __('This refund has already been reviewed.')]);
            }
            if ($approve && ! $this->limit->mayApprove($refund, $actor)) {
                throw ValidationException::withMessages(['status' => __('Only a super admin can approve a refund this large.')]);
            }
            $refund->forceFill([
                'status' => $approve ? PaymentRefund::APPROVED : PaymentRefund::REJECTED,
                'reviewed_by_user_id' => $actor->getKey(), 'reviewed_at' => now(), 'review_note' => $note,
            ])->save();
            $this->log($actor, $approve ? 'approved' : 'rejected', $refund);
        });
    }

    /**
     * @param  array{method: string, paid_on: string, payment_reference?: string|null}  $data
     *
     * @throws ValidationException when the refund is not approved
     */
    public function markPaid(PaymentRefund $refund, array $data, ?UploadedFile $proof, ?User $actor): PaymentRefund
    {
        [$path, $mime] = $proof === null ? [null, null] : $this->payments->storeReceipt($proof, 'proof');

        try {
            return $this->change($refund, function (PaymentRefund $refund) use ($data, $path, $mime, $actor): void {
                if (! in_array($refund->status, [PaymentRefund::APPROVED, PaymentRefund::PROCESSING], true)) {
                    throw ValidationException::withMessages(['status' => __('Only an approved refund can be marked as paid.')]);
                }
                $refund->forceFill([
                    'status' => PaymentRefund::PAID, 'method' => $data['method'], 'paid_on' => $data['paid_on'],
                    'payment_reference' => $data['payment_reference'] ?? null, 'proof_path' => $path, 'proof_mime' => $mime,
                    'paid_by_user_id' => $actor?->getKey(),
                ])->save();
                $this->log($actor, 'paid', $refund);
            });
        } catch (Throwable $exception) {
            if ($path !== null) {
                Storage::disk(PaymentRecorder::DISK)->delete($path);
            }

            throw $exception;
        }
    }

    /**
     * Takes the refund out of reach of anybody else while the provider is asked.
     *
     * @throws ValidationException when it is not approved or was already sent
     */
    public function reserveForProvider(PaymentRefund $refund, User $actor): void
    {
        $this->change($refund, function (PaymentRefund $refund) use ($actor): void {
            if ($refund->status !== PaymentRefund::APPROVED) {
                throw ValidationException::withMessages(['status' => __('Only an approved refund can be sent to the provider, and only once.')]);
            }
            $refund->forceFill(['status' => PaymentRefund::PROCESSING, 'provider_note' => null])->save();
            $this->log($actor, 'sent_to_provider', $refund);
        });
    }

    public function noteProvider(PaymentRefund $refund, ?string $providerRefundId, ?string $note): void
    {
        $this->change($refund, function (PaymentRefund $refund) use ($providerRefundId, $note): void {
            $refund->forceFill([
                'provider_refund_id' => $providerRefundId === null ? $refund->provider_refund_id : Str::substr($providerRefundId, 0, 100),
                'provider_note' => $note === null ? $refund->provider_note : Str::substr($note, 0, 300),
            ])->save();
        });
    }

    /** The provider did not send the money: the refund is approved again and can be paid another way. */
    public function releaseFromProvider(PaymentRefund $refund, string $note, User $actor): void
    {
        $this->change($refund, function (PaymentRefund $refund) use ($note, $actor): void {
            if ($refund->status !== PaymentRefund::PROCESSING) {
                throw ValidationException::withMessages(['status' => __('This refund is not with the provider.')]);
            }
            $refund->forceFill(['status' => PaymentRefund::APPROVED, 'provider_refund_id' => null, 'provider_note' => Str::substr($note, 0, 300)])->save();
            $this->log($actor, 'returned_by_provider', $refund);
        });
    }

    public function downloadProof(PaymentRefund $refund): StreamedResponse
    {
        abort_if($refund->proof_path === null, 404);

        return $this->payments->download($refund->proof_path, (string) $refund->proof_mime, 'refund-'.$refund->reference);
    }

    /** Money received minus every refund that is paid, approved or still waiting. */
    public static function refundable(PaymentRecord $payment): BigDecimal
    {
        $taken = PaymentRefund::query()->where('payment_record_id', $payment->getKey())
            ->where('status', '!=', PaymentRefund::REJECTED)->sum(PaymentRefund::raw('ROUND(amount * 100)'));

        return Money::of($payment->amount)->minus(Money::fromMinor($taken));
    }

    /** @param callable(PaymentRefund): void $step */
    private function change(PaymentRefund $refund, callable $step): PaymentRefund
    {
        DB::transaction(function () use ($refund, $step): void {
            PaymentRecord::query()->lockForUpdate()->findOrFail($refund->payment_record_id);
            $locked = PaymentRefund::query()->lockForUpdate()->findOrFail($refund->getKey());
            $step($locked);
            $refund->setRawAttributes($locked->getAttributes(), true);
        }, 3);

        return $refund;
    }

    private function log(?User $actor, string $action, PaymentRefund $refund): void
    {
        $this->activity->record($actor, 'refund.'.$action, $refund, [
            'reference' => $refund->reference, 'amount' => (string) $refund->amount, 'currency' => $refund->currency,
        ]);
    }
}
