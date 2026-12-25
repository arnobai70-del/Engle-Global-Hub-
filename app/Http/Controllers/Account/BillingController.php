<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\BillingDocument;
use App\Models\PaymentRecord;
use App\Services\Billing\BillingDesk;
use App\Services\Billing\BillingPdf;
use App\Services\Payments\OnlinePaymentDesk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * A customer's own quotations, invoices and money receipts.
 */
class BillingController extends Controller
{
    public function __construct(private BillingPdf $pdf) {}

    public function index(Request $request): View
    {
        return view('account.billing.index', [
            'documents' => BillingDocument::query()->visibleToCustomer($request->user())->withBalance()->latest('issue_date')->latest('id')->paginate(20),
        ]);
    }

    public function show(Request $request, int $document, OnlinePaymentDesk $payments): View
    {
        $document = $this->own($request, $document);

        return view('account.billing.show', [
            'payUrl' => $document->isInvoice() && $payments->canPay($document) ? OnlinePaymentDesk::payUrl($document, 2) : null,
            'document' => $document->load(['lines', 'invoicePayments' => fn ($query) => $query->where('status', PaymentRecord::STATUS_VERIFIED)->with('moneyReceipt')]),
        ]);
    }

    public function accept(Request $request, int $document, BillingDesk $desk): RedirectResponse
    {
        $desk->accept($this->own($request, $document), $request->user());

        return redirect()->route('billing.show', $document)->with('status', __('Thank you. Our team will send your invoice.'));
    }

    public function pdf(Request $request, int $document): Response
    {
        $document = $this->own($request, $document);

        return BillingPdf::response($this->pdf->document($document), BillingPdf::fileName($document), $request->boolean('download'));
    }

    public function receipt(Request $request, int $document, int $payment): Response
    {
        $receipt = $this->own($request, $document)->invoicePayments()->where('status', PaymentRecord::STATUS_VERIFIED)->findOrFail($payment)->moneyReceipt ?? abort(404);

        return BillingPdf::response($this->pdf->receipt($receipt), BillingPdf::fileName($receipt), $request->boolean('download'));
    }

    /** Somebody else's document looks the same as one that does not exist. */
    private function own(Request $request, int $document): BillingDocument
    {
        return BillingDocument::query()->visibleToCustomer($request->user())->findOrFail($document);
    }
}
