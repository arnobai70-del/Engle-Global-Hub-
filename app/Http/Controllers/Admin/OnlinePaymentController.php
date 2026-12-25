<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BillingDocument;
use App\Models\OnlinePayment;
use App\Models\PaymentRefund;
use App\Services\ActivityRecorder;
use App\Services\Billing\Money;
use App\Services\Billing\RefundDesk;
use App\Services\Payments\OnlinePaymentDesk;
use App\Services\Payments\PaymentGateways;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OnlinePaymentController extends Controller
{
    public function __construct(private OnlinePaymentDesk $desk) {}

    public function index(Request $request, PaymentGateways $gateways): View
    {
        $status = array_key_exists((string) $request->query('status'), OnlinePayment::STATUSES) ? (string) $request->query('status') : '';

        return view('admin.online-payments.index', [
            'payments' => $this->visible($request)->with(['invoice:id,number,customer_name', 'paymentRecord:id,reference'])
                ->when($status !== '', fn ($query) => $query->where('status', $status))->latest('id')->paginate(25)->withQueryString(),
            'status' => $status,
            'gateways' => $gateways->all(),
            'offered' => array_keys($gateways->offered()),
        ]);
    }

    public function recheck(Request $request, OnlinePayment $payment): RedirectResponse
    {
        abort_unless($this->visible($request)->whereKey($payment->getKey())->exists(), 403);
        $asked = $this->desk->confirm($payment);

        return back()->with('status', $asked ? __('Checked with the provider: :status', ['status' => __($payment->refresh()->statusLabel())]) : __('The provider could not be asked. It will be tried again automatically.'));
    }

    public function accept(Request $request, OnlinePayment $payment): RedirectResponse
    {
        abort_unless($this->visible($request)->whereKey($payment->getKey())->exists(), 403);
        $this->desk->acceptReviewed($payment, $request->user());

        return back()->with('status', __('Payment accepted and receipt made.'));
    }

    /** The part payment a customer may choose online. */
    public function partAmount(Request $request, BillingDocument $document, ActivityRecorder $activity): RedirectResponse
    {
        abort_unless(BillingDocument::query()->visibleToStaff($request->user())->whereKey($document->getKey())->exists(), 403);
        abort_unless($document->isIssuedInvoice(), 404);
        $data = $request->validate(['online_part_amount' => ['nullable', 'decimal:0,2', 'min:10', 'max:9999999999.99']]);
        $amount = filled($data['online_part_amount'] ?? null) ? (string) $data['online_part_amount'] : null;
        if ($amount !== null && Money::of($amount)->isGreaterThan(Money::of($document->total))) {
            throw ValidationException::withMessages(['online_part_amount' => __('The part payment cannot be more than the total.')]);
        }
        $document->forceFill(['online_part_amount' => $amount])->save();
        $activity->record($request->user(), 'invoice.part_payment_set', $document, ['number' => $document->number, 'amount' => $amount]);

        return redirect()->route('admin.billing.show', $document)->with('status', __('Changes saved.'));
    }

    public function refund(Request $request, PaymentRefund $refund): RedirectResponse
    {
        $this->authorizeRefund($request, $refund);
        $refund = $this->desk->refund($refund, $request->user());

        return redirect()->route('admin.refunds.show', $refund)->with('status', $refund->status === PaymentRefund::PAID ? __('The provider confirmed the refund.') : __('Refund sent to the provider. Check its status before doing anything else.'));
    }

    public function checkRefund(Request $request, PaymentRefund $refund): RedirectResponse
    {
        $this->authorizeRefund($request, $refund);
        $refund = $this->desk->checkRefund($refund, $request->user());

        return redirect()->route('admin.refunds.show', $refund)->with('status', __('Checked with the provider: :status', ['status' => __($refund->statusLabel())]));
    }

    /** After staff saw in the merchant panel that the provider did not send the money. */
    public function releaseRefund(Request $request, PaymentRefund $refund, RefundDesk $refunds): RedirectResponse
    {
        $this->authorizeRefund($request, $refund);
        $data = $request->validate(['provider_note' => ['required', 'string', 'min:5', 'max:300']]);
        $refunds->releaseFromProvider($refund, $data['provider_note'], $request->user());

        return redirect()->route('admin.refunds.show', $refund)->with('status', __('The refund can be paid again.'));
    }

    /** @return Builder<OnlinePayment> */
    private function visible(Request $request): Builder
    {
        return OnlinePayment::query()->whereIn('invoice_id', BillingDocument::query()->visibleToStaff($request->user())->select('id'));
    }

    private function authorizeRefund(Request $request, PaymentRefund $refund): void
    {
        abort_unless(PaymentRefund::query()->visibleToStaff($request->user())->whereKey($refund->getKey())->exists(), 403);
    }
}
