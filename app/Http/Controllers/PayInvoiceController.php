<?php

namespace App\Http\Controllers;

use App\Contracts\Payments\OnlinePaymentGateway;
use App\Models\BillingDocument;
use App\Models\OnlinePayment;
use App\Services\Payments\OnlinePaymentDesk;
use App\Services\Payments\PaymentGateways;
use Brick\Math\BigDecimal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

/**
 * Pay an invoice online. The pages open only through a signed link that runs
 * out, so a guest can pay and nobody can browse other invoices.
 */
class PayInvoiceController extends Controller
{
    public function __construct(private OnlinePaymentDesk $desk, private PaymentGateways $gateways) {}

    public function show(BillingDocument $document): View
    {
        abort_unless($document->isInvoice() && ! $document->isDraft(), 404);
        $choices = $this->desk->choices($document);

        return view('pay.show', [
            'document' => $document,
            'balance' => $document->balance(),
            'choices' => $choices,
            'gateways' => array_filter($this->gateways->offered(), fn (OnlinePaymentGateway $gateway): bool => array_filter($choices, fn (BigDecimal $amount): bool => $gateway->accepts($amount, $document->currency)) !== []),
            'startUrl' => URL::temporarySignedRoute('pay.start', now()->addHours(2), ['document' => $document->getKey()]),
        ]);
    }

    public function start(Request $request, BillingDocument $document): RedirectResponse
    {
        abort_unless($document->isInvoice() && ! $document->isDraft(), 404);
        $data = $request->validate([
            'gateway' => ['required', 'string', 'max:30'],
            'amount' => ['required', 'in:full,part'],
        ]);
        [, $url] = $this->desk->start($document, $data['gateway'], $data['amount'], $request->user());

        return redirect()->away($url);
    }

    /**
     * Where the provider sends the browser back. Its answer is only a hint; the
     * desk asks the provider directly.
     */
    public function comeBack(Request $request, string $gateway, string $reference): RedirectResponse
    {
        $payment = OnlinePayment::query()->where('gateway', $gateway)->where('reference', $reference)->firstOrFail();
        $hints = array_filter($request->only(['val_id', 'status', 'result']), fn (mixed $value): bool => is_string($value) && strlen($value) <= 191);
        $this->desk->confirm($payment, $hints);

        return redirect()->away(OnlinePaymentDesk::resultUrl($payment), 303);
    }

    public function result(string $reference): View
    {
        $payment = OnlinePayment::query()->where('reference', $reference)->firstOrFail();
        if ($payment->isOpen() && ($payment->checked_at === null || $payment->checked_at->lt(now()->subSeconds(15)))) {
            $this->desk->confirm($payment);
        }

        return view('pay.result', ['payment' => $payment->load(['invoice', 'paymentRecord.moneyReceipt']), 'payUrl' => $this->desk->canPay($payment->invoice) ? OnlinePaymentDesk::payUrl($payment->invoice, 24) : null]);
    }
}
