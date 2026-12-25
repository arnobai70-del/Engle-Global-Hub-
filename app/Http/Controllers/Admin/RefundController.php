<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentRecord;
use App\Models\PaymentRefund;
use App\Services\Billing\OfficeDate;
use App\Services\Billing\RefundDesk;
use App\Services\Billing\RefundLimit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RefundController extends Controller
{
    public function __construct(private RefundDesk $refunds, private RefundLimit $limit) {}

    public function index(Request $request): View
    {
        $status = array_key_exists((string) $request->query('status'), PaymentRefund::STATUSES) ? (string) $request->query('status') : '';

        return view('admin.refunds.index', [
            'refunds' => PaymentRefund::query()->visibleToStaff($request->user())->with(['payment.invoice:id,number', 'requestedBy:id,name'])
                ->when($status !== '', fn ($query) => $query->where('status', $status))
                ->latest('id')->paginate(25)->withQueryString(),
            'status' => $status,
            'limit' => $this->limit->amount(),
        ]);
    }

    public function show(Request $request, PaymentRefund $refund): View
    {
        $this->authorizeView($request, $refund);

        return view('admin.refunds.show', ['refund' => $refund->load(['payment.payable', 'payment.invoice', 'requestedBy:id,name', 'reviewedBy:id,name', 'paidBy:id,name']),
            'mayApprove' => $this->limit->mayApprove($refund, $request->user()),
        ]);
    }

    public function store(Request $request, PaymentRecord $payment): RedirectResponse
    {
        abort_unless(PaymentRecord::query()->visibleToStaff($request->user())->whereKey($payment->getKey())->exists(), 403);
        $data = $request->validate([
            'amount' => ['required', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'method' => ['required', Rule::in([...array_keys(PaymentRecord::METHODS), ...(isset(PaymentRecord::ONLINE_METHODS[$payment->method]) ? [$payment->method] : [])])],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        return $this->toShow($this->refunds->request($payment, [...$data, 'amount' => (string) $data['amount']], $request->user()), __('Refund requested. Another person must approve it.'));
    }

    public function review(Request $request, PaymentRefund $refund): RedirectResponse
    {
        $this->authorizeView($request, $refund);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);
        $this->refunds->review($refund, $data['decision'] === 'approve', $data['review_note'] ?? null, $request->user());

        return $this->toShow($refund, $data['decision'] === 'approve' ? __('Refund approved. Pay the customer, then mark it as paid.') : __('Refund rejected.'));
    }

    public function pay(Request $request, PaymentRefund $refund): RedirectResponse
    {
        $this->authorizeView($request, $refund);
        $data = $request->validate([
            'method' => ['required', Rule::in(array_keys($refund->selectableMethods()))],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.OfficeDate::today()],
            'payment_reference' => ['nullable', 'string', 'max:100', 'required_unless:method,cash'],
            'proof' => ['nullable', File::types(['pdf', 'jpg', 'jpeg', 'png'])->max(5120)],
        ]);

        return $this->toShow($this->refunds->markPaid($refund, $data, $request->file('proof'), $request->user()), __('Refund marked as paid.'));
    }

    public function proof(Request $request, PaymentRefund $refund): StreamedResponse
    {
        $this->authorizeView($request, $refund);

        return $this->refunds->downloadProof($refund);
    }

    private function toShow(PaymentRefund $refund, string $message): RedirectResponse
    {
        return redirect()->route('admin.refunds.show', $refund)->with('status', $message);
    }

    private function authorizeView(Request $request, PaymentRefund $refund): void
    {
        abort_unless(PaymentRefund::query()->visibleToStaff($request->user())->whereKey($refund->getKey())->exists(), 403);
    }
}
