<?php

namespace App\Services\Payments;

use App\Contracts\Payments\OnlinePaymentGateway;
use App\Models\BillingDocument;
use App\Models\OnlinePayment;
use App\Models\PaymentRecord;
use App\Models\PaymentRefund;
use App\Models\User;
use App\Services\ActivityRecorder;
use App\Services\Billing\InvoiceBalance;
use App\Services\Billing\Money;
use App\Services\Billing\MoneyReceiptIssuer;
use App\Services\Billing\OfficeDate;
use App\Services\Billing\RefundDesk;
use Brick\Math\BigDecimal;
use Brick\Math\Exception\MathException;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Starts, confirms and refunds online invoice payments. A payment counts only
 * after the provider itself confirmed it to this server; what the browser says
 * is never enough.
 */
class OnlinePaymentDesk
{
    public function __construct(
        private PaymentGateways $gateways,
        private ActivityRecorder $activity,
        private MoneyReceiptIssuer $receipts,
        private RefundDesk $refunds,
    ) {}

    /** The signed link a customer can pay with, without an account. */
    public static function payUrl(BillingDocument $invoice, ?int $hours = null): string
    {
        return URL::temporarySignedRoute('pay.show', now()->addHours($hours ?? 24 * (int) config('payments.link_days', 7)), ['document' => $invoice->getKey()]);
    }

    public static function resultUrl(OnlinePayment $payment): string
    {
        return URL::temporarySignedRoute('pay.result', now()->addDay(), ['reference' => $payment->reference]);
    }

    /**
     * What the customer may pay now: everything that is open, and the part
     * payment staff allow when it is smaller than that.
     *
     * @return array<string, BigDecimal>
     */
    public function choices(BillingDocument $invoice): array
    {
        $open = InvoiceBalance::open($invoice);
        if (! $invoice->isIssuedInvoice() || $invoice->currency !== 'BDT' || ! $open->isPositive()) {
            return [];
        }
        $part = Money::of($invoice->online_part_amount);

        return ['full' => $open, ...($part->isPositive() && $part->isLessThan($open) ? ['part' => $part] : [])];
    }

    public function canPay(BillingDocument $invoice): bool
    {
        foreach ($this->choices($invoice) as $amount) {
            if ($this->gateways->offered($amount, $invoice->currency) !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{0: OnlinePayment, 1: string} the payment and the provider's page
     *
     * @throws ValidationException
     */
    public function start(BillingDocument $invoice, string $gatewayKey, string $choice, ?User $user): array
    {
        $this->finishOpenPayments($invoice);

        $amount = $this->choices($invoice)[$choice] ?? null;
        $gateway = $amount === null ? null : ($this->gateways->offered($amount, $invoice->currency)[$gatewayKey] ?? null);
        if ($gateway === null) {
            throw ValidationException::withMessages(['gateway' => __('This payment is not possible now. Refresh the page and try again.')]);
        }

        $payment = OnlinePayment::query()->create([
            'reference' => 'EGHP'.Str::upper(Str::random(20)),
            'invoice_id' => $invoice->getKey(), 'user_id' => $user?->getKey(),
            'gateway' => $gateway->key(), 'mode' => $gateway->mode(),
            'amount' => (string) $amount, 'currency' => $invoice->currency, 'status' => OnlinePayment::CREATED,
        ]);

        try {
            $url = $gateway->start($payment, route('api.payments.return', ['gateway' => $gateway->key(), 'reference' => $payment->reference]));
        } catch (GatewayException $exception) {
            $this->report($payment, $exception);
            $payment->forceFill(['status' => OnlinePayment::FAILED, 'note' => $exception->getMessage()])->save();
            throw ValidationException::withMessages(['gateway' => __('The payment page could not be opened. No money was taken. Please try again.')]);
        }
        $payment->forceFill(['status' => OnlinePayment::PENDING])->save();

        return [$payment, $url];
    }

    /**
     * Asks the provider about a payment and saves the answer. Safe to call any
     * number of times, in any order and at the same moment.
     *
     * @param  array<string, string>  $hints
     * @return bool false when the provider could not be asked and it should be tried again
     */
    public function confirm(OnlinePayment $payment, array $hints = []): bool
    {
        try {
            return Cache::lock('online-payment:'.$payment->getKey(), 120)->block(20, function () use ($payment, $hints): bool {
                $payment->refresh();
                if ($this->isDecided($payment)) {
                    return true;
                }
                $gateway = $this->gateways->find($payment->gateway);
                if ($gateway === null) {
                    return false;
                }
                try {
                    $result = $gateway->confirm($payment, $hints);
                } catch (GatewayException $exception) {
                    $this->report($payment, $exception);
                    $payment->forceFill(['checked_at' => now()])->save();

                    return false;
                }
                $this->save($payment, $result);

                return true;
            });
        } catch (LockTimeoutException) {
            return false;
        }
    }

    /** Staff accept a payment the provider confirmed but marked as risky. */
    public function acceptReviewed(OnlinePayment $payment, User $actor): void
    {
        DB::transaction(function () use ($payment, $actor): void {
            $locked = OnlinePayment::query()->lockForUpdate()->findOrFail($payment->getKey());
            if ($locked->status !== OnlinePayment::REVIEW || ! $locked->can_accept) {
                throw ValidationException::withMessages(['payment' => __('This payment cannot be accepted here.')]);
            }
            $this->recordMoney($locked, $actor);
            $this->activity->record($actor, 'online_payment.accepted', $locked, ['reference' => $locked->reference]);
        }, 3);
    }

    /** The scheduled job: asks again about unfinished payments and gives up on old ones. */
    public function recheckOpen(int $limit = 100): int
    {
        $checked = 0;
        OnlinePayment::query()->open()->where('created_at', '<', now()->subMinutes(3))
            // Every run in the first hour, afterwards once an hour.
            ->where(fn ($query) => $query->whereNull('checked_at')->orWhere('created_at', '>', now()->subHour())->orWhere('checked_at', '<', now()->subHour()))
            ->orderBy('checked_at')->orderBy('id')->limit($limit)->get()
            ->each(function (OnlinePayment $payment) use (&$checked): void {
                $asked = $this->confirm($payment);
                $payment->refresh();
                if ($asked && $payment->isOpen() && $payment->created_at->lt(now()->subHours((int) config('payments.pending_hours', 25)))) {
                    $payment->forceFill(['status' => OnlinePayment::EXPIRED])->save();
                }
                $checked++;
            });

        return $checked;
    }

    /** The provider payment behind a payment record, when its money can go back online. */
    public function refundable(PaymentRecord $record): ?OnlinePayment
    {
        $payment = OnlinePayment::query()->where('payment_record_id', $record->getKey())->first();

        return $payment !== null && $this->gateways->find($payment->gateway) !== null ? $payment : null;
    }

    /**
     * Sends an approved refund to the provider. The refund is reserved first, so
     * a second click or a lost answer can never send the money twice.
     *
     * @throws ValidationException
     */
    public function refund(PaymentRefund $refund, User $actor): PaymentRefund
    {
        $payment = $this->refundable($refund->payment);
        if ($payment === null) {
            throw ValidationException::withMessages(['status' => __('This payment was not made online.')]);
        }
        $gateway = $this->gateway($payment);
        $this->refunds->reserveForProvider($refund, $actor);

        try {
            $answer = $gateway->refund($payment, Money::of($refund->amount), $refund->reference);
        } catch (GatewayException $exception) {
            $this->report($payment, $exception);
            if (! $exception->uncertain) {
                $this->refunds->releaseFromProvider($refund, $exception->getMessage(), $actor);
                throw ValidationException::withMessages(['status' => __('The provider refused the refund: :reason', ['reason' => $exception->getMessage()])]);
            }
            $this->refunds->noteProvider($refund, null, __('No clear answer. Check the provider\'s merchant panel before doing anything else.'));

            return $refund->refresh();
        }

        return $this->finishRefund($refund, $answer, $actor);
    }

    public function checkRefund(PaymentRefund $refund, User $actor): PaymentRefund
    {
        $payment = $this->refundable($refund->payment);
        if ($payment === null || $refund->status !== PaymentRefund::PROCESSING || blank($refund->provider_refund_id)) {
            throw ValidationException::withMessages(['status' => __('There is no provider refund to check.')]);
        }
        try {
            $answer = $this->gateway($payment)->refundStatus($payment, (string) $refund->provider_refund_id);
        } catch (GatewayException $exception) {
            throw ValidationException::withMessages(['status' => $exception->getMessage()]);
        }

        return $this->finishRefund($refund, $answer, $actor);
    }

    private function finishRefund(PaymentRefund $refund, GatewayRefund $answer, User $actor): PaymentRefund
    {
        $this->refunds->noteProvider($refund, $answer->id, $answer->note);
        if ($answer->completed && $this->sameAmount($answer->amount, (string) $refund->amount)) {
            $this->refunds->markPaid($refund, ['method' => $refund->payment->method, 'paid_on' => OfficeDate::today(), 'payment_reference' => $answer->id], null, $actor);
        }

        return $refund->refresh();
    }

    private function gateway(OnlinePayment $payment): OnlinePaymentGateway
    {
        return $this->gateways->find($payment->gateway) ?? throw ValidationException::withMessages(['status' => __('This payment was not made online.')]);
    }

    /** A customer who opens the page again may already have paid a moment ago. */
    private function finishOpenPayments(BillingDocument $invoice): void
    {
        OnlinePayment::query()->open()->where('invoice_id', $invoice->getKey())->where('created_at', '>', now()->subHour())
            ->latest('id')->limit(3)->get()->each(fn (OnlinePayment $payment): bool => $this->confirm($payment));
    }

    private function save(OnlinePayment $payment, GatewayResult $result): void
    {
        DB::transaction(function () use ($payment, $result): void {
            $locked = OnlinePayment::query()->lockForUpdate()->findOrFail($payment->getKey());
            if ($this->isDecided($locked)) {
                return;
            }
            $locked->checked_at = now();

            if ($result->status !== GatewayResult::PAID) {
                // "Pending" must not undo a failure the customer already saw.
                if ($result->status !== GatewayResult::PENDING) {
                    $locked->status = $result->status === GatewayResult::CANCELLED ? OnlinePayment::CANCELLED : OnlinePayment::FAILED;
                    $locked->note = $result->note;
                }
                $locked->save();

                return;
            }

            $locked->channel = $result->channel;
            $problem = $this->mismatch($locked, $result);
            if ($problem === null && $result->transactionId !== null) {
                $locked->provider_transaction_id = $result->transactionId;
            }
            if ($problem !== null || $result->risky) {
                $locked->forceFill([
                    'status' => OnlinePayment::REVIEW, 'can_accept' => $problem === null,
                    'note' => $problem ?? 'The provider marked this payment as risky. Check it in the merchant panel first.',
                ])->save();
                $this->activity->record(null, 'online_payment.needs_review', $locked, ['reference' => $locked->reference]);

                return;
            }
            $this->recordMoney($locked, null);
        }, 3);
        $payment->refresh();
    }

    /** Paid, or confirmed as paid and waiting for a person. A mismatch may be asked about again. */
    private function isDecided(OnlinePayment $payment): bool
    {
        return $payment->status === OnlinePayment::PAID || ($payment->status === OnlinePayment::REVIEW && $payment->can_accept);
    }

    /** Transaction number, our reference, amount and currency must all match. */
    private function mismatch(OnlinePayment $payment, GatewayResult $result): ?string
    {
        return match (true) {
            $result->reference !== $payment->reference => 'The provider reported a different payment reference.',
            blank($result->transactionId) => 'The provider gave no transaction number.',
            $result->currency !== $payment->currency => 'The provider reported another currency.',
            ! $this->sameAmount($result->amount, (string) $payment->amount) => 'The provider reported another amount: '.Str::substr((string) $result->amount, 0, 30).'.',
            OnlinePayment::query()->whereKeyNot($payment->getKey())->where('gateway', $payment->gateway)->where('mode', $payment->mode)->where('provider_transaction_id', $result->transactionId)->exists() => 'This transaction number was already used for another payment.',
            PaymentRecord::query()->where('payer_reference', $result->transactionId)->where('status', '!=', PaymentRecord::STATUS_REJECTED)->exists() => 'Staff already recorded a payment with this transaction number by hand.',
            default => null,
        };
    }

    private function sameAmount(?string $reported, string $expected): bool
    {
        try {
            return $reported !== null && $reported !== '' && BigDecimal::of($reported)->isEqualTo($expected);
        } catch (MathException) {
            return false;
        }
    }

    /**
     * Turns a confirmed payment into a verified payment record with a money
     * receipt. The money is real even if the invoice was settled or cancelled
     * meanwhile, so it is always recorded; staff can refund it.
     */
    private function recordMoney(OnlinePayment $payment, ?User $actor): void
    {
        $invoice = $payment->invoice;
        $payable = $invoice->source ?? $invoice;
        try {
            $record = PaymentRecord::query()->create([
                'reference' => 'EGH-PAY-'.Str::upper(Str::random(10)),
                'payable_type' => $payable->getMorphClass(), 'payable_id' => $payable->getKey(), 'invoice_id' => $invoice->getKey(),
                'amount' => $payment->amount, 'currency' => $payment->currency,
                'method' => PaymentRecord::onlineMethod($payment->gateway),
                'paid_on' => OfficeDate::today(), 'payer_reference' => $payment->provider_transaction_id,
                'purpose' => ($payment->isSandbox() ? 'SANDBOX TEST – ' : '').'Invoice '.$invoice->number,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['payment' => __('A payment with this transaction reference has already been recorded.')]);
        }
        $record->forceFill([
            'status' => PaymentRecord::STATUS_VERIFIED, 'verified_by_user_id' => $actor?->getKey(), 'verified_at' => now(),
            'verification_note' => 'Confirmed by the payment provider.',
        ])->save();
        $payment->forceFill(['status' => OnlinePayment::PAID, 'paid_at' => now(), 'payment_record_id' => $record->getKey(), 'can_accept' => false])->save();
        $this->activity->record($actor, 'payment.verified', $record, ['reference' => $record->reference, 'gateway' => $payment->gateway, 'mode' => $payment->mode]);
        $this->receipts->issue($record, $actor);
    }

    private function report(OnlinePayment $payment, GatewayException $exception): void
    {
        Log::warning('Online payment provider problem.', ['gateway' => $payment->gateway, 'mode' => $payment->mode, 'reference' => $payment->reference, 'problem' => $exception->getMessage()]);
    }
}
