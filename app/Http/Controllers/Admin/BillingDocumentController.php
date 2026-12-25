<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BusinessService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveBillingDocumentRequest;
use App\Models\BillingDocument;
use App\Notifications\BillingDocumentSent;
use App\Services\ActivityRecorder;
use App\Services\Billing\BillingDesk;
use App\Services\Billing\BillingPdf;
use App\Services\Billing\BillingSource;
use App\Services\Billing\OfficeDate;
use App\Services\Payments\OnlinePaymentDesk;
use App\Services\Payments\PaymentRecorder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Quotations and invoices in the back office. Both are billing documents, so
 * they share their pages; {type} in the URL is "quotations" or "invoices".
 */
class BillingDocumentController extends Controller
{
    /** @var array<string, string> */
    public const TYPES = ['quotations' => BillingDocument::QUOTATION, 'invoices' => BillingDocument::INVOICE];

    public function __construct(private BillingDesk $desk, private BillingSource $sources, private BillingPdf $pdf) {}

    public function index(Request $request, string $type): View
    {
        $documentType = self::TYPES[$type];
        $status = in_array($request->query('status'), BillingDocument::TYPE_STATUSES[$documentType], true) ? (string) $request->query('status') : '';
        $search = trim((string) $request->query('search', ''));

        return view('admin.billing.index', [
            'type' => $type,
            'documents' => BillingDocument::query()->where('type', $documentType)->visibleToStaff($request->user())
                ->when($status !== '', fn ($query) => $query->where('status', $status))
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('number', 'like', '%'.$search.'%')
                    ->orWhere('customer_name', 'like', '%'.$search.'%')
                    ->orWhere('customer_email', 'like', '%'.$search.'%')
                    ->orWhere('customer_phone', 'like', '%'.$search.'%')))
                ->latest('id')->paginate(25)->withQueryString(),
            'filters' => ['status' => $status, 'search' => $search],
            'statuses' => array_intersect_key(BillingDocument::STATUSES, array_flip(BillingDocument::TYPE_STATUSES[$documentType])),
        ]);
    }

    public function create(Request $request, string $type): View
    {
        $source = $this->source($request);
        $prefill = $source === null ? ['lines' => []] : $this->sources->prefill($source);
        $lines = $prefill['lines'];
        unset($prefill['lines']);

        $document = (new BillingDocument)->forceFill([
            'type' => self::TYPES[$type], 'locale' => 'en', 'currency' => 'BDT',
            'valid_until' => OfficeDate::inDays(7), 'due_date' => OfficeDate::inDays(7), ...$prefill,
        ]);

        return $this->form($document, $source, $lines);
    }

    /** One click from an enquiry whose prices are known: makes the draft, or opens the draft that is already there. */
    public function quick(Request $request, string $type): RedirectResponse
    {
        $source = $this->source($request) ?? abort(404);
        $prefill = $this->sources->prefill($source);
        if (! BillingSource::isPriced($prefill)) {
            return redirect()->route('admin.billing.create', ['type' => $type, 'source_type' => BillingSource::key($source), 'source_id' => $source->getKey()]);
        }

        $document = DB::transaction(function () use ($source, $type, $prefill, $request): BillingDocument {
            $source::query()->lockForUpdate()->findOrFail($source->getKey());

            return BillingDocument::query()->whereMorphedTo('source', $source)->where(['type' => self::TYPES[$type], 'status' => BillingDocument::DRAFT])->latest('id')->first()
                ?? $this->desk->create(self::TYPES[$type], [
                    ...$prefill, 'locale' => 'en', 'currency' => 'BDT', 'valid_until' => OfficeDate::inDays(7), 'due_date' => OfficeDate::inDays(7),
                    'customer_address' => null, 'discount' => null, 'service_charge' => null, 'vat_rate' => null, 'terms' => null,
                ], $source, $request->user());
        }, 3);

        return $this->toShow($document, __('Draft ready. Check it, then send or issue it.'));
    }

    public function store(SaveBillingDocumentRequest $request, string $type): RedirectResponse
    {
        $document = $this->desk->create(self::TYPES[$type], $request->document(), $this->source($request), $request->user());

        return $this->toShow($document, __('Draft saved. Check it, then send or issue it.'));
    }

    public function show(Request $request, BillingDocument $document, OnlinePaymentDesk $payments): View
    {
        $this->authorizeView($request, $document);

        return view('admin.billing.show', [
            'payUrl' => $document->isInvoice() && $payments->canPay($document) ? OnlinePaymentDesk::payUrl($document) : null,
            'document' => $document->load(['lines', 'source', 'createdBy:id,name', 'quotation:id,number', 'invoices:id,quotation_id,number,status', 'replaces:id,number', 'replacements:id,replaces_id,number,status', 'invoicePayments.moneyReceipt']),
        ]);
    }

    public function edit(Request $request, BillingDocument $document): View|RedirectResponse
    {
        $this->authorizeView($request, $document);
        if (! $document->isDraft()) {
            return $this->toShow($document, __('Only a draft can be edited. Cancel and reissue the document instead.'));
        }

        return $this->form($document, $document->source, $document->lines->map->only(['description', 'quantity', 'unit_price'])->all());
    }

    public function update(SaveBillingDocumentRequest $request, BillingDocument $document): RedirectResponse
    {
        $this->authorizeView($request, $document);

        return $this->toShow($this->desk->update($document, $request->document(), $request->user()), __('Changes saved.'));
    }

    public function send(Request $request, BillingDocument $document): RedirectResponse
    {
        $this->authorizeView($request, $document);

        return $this->toShow($this->desk->markSent($document, $request->user()), __('Quotation marked as sent.'));
    }

    public function accept(Request $request, BillingDocument $document): RedirectResponse
    {
        $this->authorizeView($request, $document);

        return $this->toShow($this->desk->accept($document, $request->user()), __('Quotation accepted.'));
    }

    public function convert(Request $request, BillingDocument $document): RedirectResponse
    {
        $this->authorizeView($request, $document);

        return $this->toShow($this->desk->convert($document, $request->user()), __('Draft invoice made from the quotation. Check it, then issue it.'));
    }

    public function issue(Request $request, BillingDocument $document): RedirectResponse
    {
        $this->authorizeView($request, $document);

        return $this->toShow($this->desk->issue($document, $request->user()), __('Invoice issued. It can no longer be edited.'));
    }

    public function email(Request $request, BillingDocument $document, ActivityRecorder $activity): RedirectResponse
    {
        $this->authorizeView($request, $document);
        if (blank($document->customer_email)) {
            throw ValidationException::withMessages(['document' => __('This customer has no email address.')]);
        }
        if ($document->isQuotation() && $document->isDraft()) {
            $this->desk->markSent($document, $request->user());
        }
        if ($document->isDraft() || $document->status === BillingDocument::CANCELLED) {
            throw ValidationException::withMessages(['document' => __('Issue the document before you email it.')]);
        }

        Notification::route('mail', [$document->customer_email => $document->customer_name])
            ->notify((new BillingDocumentSent($document))->locale($document->locale));
        $activity->record($request->user(), $document->type.'.emailed', $document, ['number' => $document->displayNumber()]);

        return $this->toShow($document, __('The PDF is being emailed to the customer.'));
    }

    public function cancel(Request $request, BillingDocument $document): RedirectResponse
    {
        $this->authorizeView($request, $document);
        $data = $request->validate([
            'cancel_reason' => ['required', 'string', 'min:5', 'max:500'],
            'reissue' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('reissue')) {
            return redirect()->route('admin.billing.edit', $this->desk->reissue($document, $data['cancel_reason'], $request->user()))
                ->with('status', __('The old document is cancelled. Correct this new draft and issue it.'));
        }

        return $this->toShow($this->desk->cancel($document, $data['cancel_reason'], $request->user()), __('Document cancelled.'));
    }

    public function pdf(Request $request, BillingDocument $document): Response
    {
        $this->authorizeView($request, $document);

        return BillingPdf::response($this->pdf->document($document), BillingPdf::fileName($document), $request->boolean('download'));
    }

    /** @param list<array{description: string, quantity: string, unit_price: string}> $lines */
    private function form(BillingDocument $document, ?Model $source, array $lines): View
    {
        return view('admin.billing.form', [
            'document' => $document,
            'type' => array_search($document->type, self::TYPES, true),
            'source' => $source,
            'lines' => $lines === [] ? [['description' => '', 'quantity' => '1', 'unit_price' => '']] : $lines,
            'services' => BusinessService::cases(),
            'currencies' => PaymentRecorder::currencies(),
        ]);
    }

    private function source(Request $request): ?Model
    {
        $type = (string) $request->input('source_type', '');

        return $type === '' ? null : $this->sources->find($type, (int) $request->input('source_id'), $request->user());
    }

    private function toShow(BillingDocument $document, string $message): RedirectResponse
    {
        return redirect()->route('admin.billing.show', $document)->with('status', $message);
    }

    private function authorizeView(Request $request, BillingDocument $document): void
    {
        abort_unless(BillingDocument::query()->visibleToStaff($request->user())->whereKey($document->getKey())->exists(), 403);
    }
}
