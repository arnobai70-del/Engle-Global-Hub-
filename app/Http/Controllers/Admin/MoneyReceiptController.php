<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentRecord;
use App\Services\Billing\BillingPdf;
use App\Services\Billing\MoneyReceiptIssuer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MoneyReceiptController extends Controller
{
    /** For payments verified before money receipts existed. */
    public function store(Request $request, PaymentRecord $payment, MoneyReceiptIssuer $receipts): RedirectResponse
    {
        $this->authorizeView($request, $payment);
        $receipt = $receipts->issue($payment, $request->user());

        return redirect()->route('admin.payments.show', $payment)->with('status', __('Money receipt :number is ready.', ['number' => $receipt->number]));
    }

    public function show(Request $request, PaymentRecord $payment, BillingPdf $pdf): Response
    {
        $this->authorizeView($request, $payment);
        $receipt = $payment->moneyReceipt ?? abort(404);

        return BillingPdf::response($pdf->receipt($receipt), BillingPdf::fileName($receipt), $request->boolean('download'));
    }

    private function authorizeView(Request $request, PaymentRecord $payment): void
    {
        abort_unless(PaymentRecord::query()->visibleToStaff($request->user())->whereKey($payment->getKey())->exists(), 403);
    }
}
