<?php

namespace App\Services\Billing;

use App\Models\BillingDocument;
use App\Models\ServiceEnquiry;
use App\Models\User;
use App\Services\ActivityRecorder;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The only place quotations and invoices are created or change. Every step locks
 * the document first, so two people cannot do the same step twice.
 */
class BillingDesk
{
    private const ATTEMPTS = 3;

    public function __construct(
        private ActivityRecorder $activity,
        private BillingCalculator $calculator,
        private DocumentNumbers $numbers,
        private BillingSource $sources,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated form data with a "lines" list
     */
    public function create(string $type, array $data, ?Model $source, User $actor): BillingDocument
    {
        return DB::transaction(function () use ($type, $data, $source, $actor): BillingDocument {
            $document = new BillingDocument;
            $document->forceFill([
                'type' => $type,
                'status' => BillingDocument::DRAFT,
                'number' => $type === BillingDocument::QUOTATION ? $this->numbers->next(DocumentNumbers::QUOTATION) : null,
                'source_type' => $source?->getMorphClass(),
                'source_id' => $source?->getKey(),
                'customer_user_id' => $this->sources->customerUserId($source),
                'created_by_user_id' => $actor->getKey(),
            ]);
            $this->fillAndSave($document, $data);
            $this->log($actor, 'created', $document);

            return $document;
        }, self::ATTEMPTS);
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException when the document is no longer a draft
     */
    public function update(BillingDocument $document, array $data, User $actor): BillingDocument
    {
        return $this->change($document, function (BillingDocument $document) use ($data, $actor): void {
            $this->require($document->isDraft(), __('Only a draft can be edited. Cancel and reissue the document instead.'));
            $this->fillAndSave($document, $data);
            $this->log($actor, 'updated', $document);
        });
    }

    public function markSent(BillingDocument $document, User $actor): BillingDocument
    {
        return $this->change($document, function (BillingDocument $document) use ($actor): void {
            $this->require($document->isQuotation() && $document->isDraft(), __('This quotation has already been sent.'));
            $this->requireTotal($document);
            if ($document->valid_until !== null && $document->valid_until->toDateString() < OfficeDate::today()) {
                throw ValidationException::withMessages(['document' => __('The "valid until" date has passed. Edit the draft first.')]);
            }
            $document->forceFill(['status' => BillingDocument::SENT, 'sent_at' => now(), 'issue_date' => OfficeDate::today()])->save();
            $this->markEnquiryQuoted($document);
            $this->log($actor, 'sent', $document);
        });
    }

    public function accept(BillingDocument $document, User $actor): BillingDocument
    {
        return $this->change($document, function (BillingDocument $document) use ($actor): void {
            $this->require($document->isQuotation() && $document->status === BillingDocument::SENT && ! $document->isPastValidity(), __('Only a sent quotation that has not expired can be accepted.'));
            $document->forceFill(['status' => BillingDocument::ACCEPTED, 'accepted_at' => now()])->save();
            $this->log($actor, 'accepted', $document);
        });
    }

    /** Makes a draft invoice from a sent or accepted quotation, once. */
    public function convert(BillingDocument $quotation, User $actor): BillingDocument
    {
        return DB::transaction(function () use ($quotation, $actor): BillingDocument {
            $locked = BillingDocument::query()->lockForUpdate()->findOrFail($quotation->getKey());
            $existing = $locked->invoices()->where('status', '!=', BillingDocument::CANCELLED)->first();
            if ($existing !== null) {
                return $existing;
            }
            $this->require($locked->isQuotation() && in_array($locked->status, [BillingDocument::SENT, BillingDocument::ACCEPTED], true) && ! $locked->isPastValidity(), __('Only a sent or accepted quotation can become an invoice.'));
            if ($locked->status === BillingDocument::SENT) {
                $locked->forceFill(['status' => BillingDocument::ACCEPTED, 'accepted_at' => now()])->save();
                $this->log($actor, 'accepted', $locked);
            }

            $invoice = $this->copy($locked, BillingDocument::INVOICE, $actor);
            $invoice->forceFill(['quotation_id' => $locked->getKey(), 'due_date' => OfficeDate::inDays(7)])->save();
            $this->log($actor, 'created', $invoice, ['from' => (string) $locked->number]);

            return $invoice;
        }, self::ATTEMPTS);
    }

    public function issue(BillingDocument $invoice, User $actor): BillingDocument
    {
        return $this->change($invoice, function (BillingDocument $invoice) use ($actor): void {
            $this->require($invoice->isInvoice() && $invoice->isDraft(), __('This invoice has already been issued.'));
            $this->requireTotal($invoice);
            $invoice->forceFill([
                'status' => BillingDocument::ISSUED,
                'number' => $this->numbers->next(DocumentNumbers::INVOICE),
                'issue_date' => OfficeDate::today(),
                'issued_at' => now(),
            ])->save();
            $this->movePayments($invoice, $actor);
            $this->log($actor, 'issued', $invoice, ['total' => (string) $invoice->total, 'currency' => $invoice->currency]);
        });
    }

    public function cancel(BillingDocument $document, string $reason, User $actor): BillingDocument
    {
        return $this->change($document, function (BillingDocument $document) use ($reason, $actor): void {
            $this->require($document->status !== BillingDocument::CANCELLED, __('This document is already cancelled.'));
            $this->require(! $document->isQuotation() || $document->invoices()->where('status', '!=', BillingDocument::CANCELLED)->doesntExist(), __('This quotation already has an invoice. Cancel the invoice first.'));
            $document->forceFill([
                'status' => BillingDocument::CANCELLED, 'cancelled_at' => now(), 'cancel_reason' => $reason, 'pdf_path' => null,
            ])->save();
            $this->log($actor, 'cancelled', $document, ['reason' => $reason]);
        });
    }

    /** Cancels a sent or issued document and opens a corrected draft with the same content. */
    public function reissue(BillingDocument $document, string $reason, User $actor): BillingDocument
    {
        return DB::transaction(function () use ($document, $reason, $actor): BillingDocument {
            $this->require(! $document->isDraft(), __('A draft can simply be edited.'));
            $this->cancel($document, $reason, $actor);

            $copy = $this->copy($document, $document->type, $actor);
            $copy->forceFill([
                'replaces_id' => $document->getKey(),
                'quotation_id' => $document->quotation_id,
                'valid_until' => $document->isQuotation() ? OfficeDate::inDays(7) : null,
                'due_date' => $document->due_date,
            ])->save();
            $this->log($actor, 'reissued', $copy, ['from' => (string) $document->number, 'reason' => $reason]);

            return $copy;
        }, self::ATTEMPTS);
    }

    /** Marks sent quotations whose last valid day has passed. */
    public function expireOld(): int
    {
        $expired = 0;
        BillingDocument::query()->quotations()->where('status', BillingDocument::SENT)
            ->whereDate('valid_until', '<', OfficeDate::today())->eachById(function (BillingDocument $document) use (&$expired): void {
                $this->change($document, function (BillingDocument $document) use (&$expired): void {
                    if ($document->isPastValidity()) {
                        $document->forceFill(['status' => BillingDocument::EXPIRED])->save();
                        $this->log(null, 'expired', $document);
                        $expired++;
                    }
                });
            });

        return $expired;
    }

    private function copy(BillingDocument $from, string $type, User $actor): BillingDocument
    {
        $copy = $from->replicate(['number', 'status', 'type', 'issue_date', 'valid_until', 'due_date', 'quotation_id', 'replaces_id', 'sent_at', 'accepted_at', 'issued_at', 'cancelled_at', 'cancel_reason', 'pdf_path']);
        $copy->forceFill([
            'type' => $type,
            'status' => BillingDocument::DRAFT,
            'number' => $type === BillingDocument::QUOTATION ? $this->numbers->next(DocumentNumbers::QUOTATION) : null,
            'created_by_user_id' => $actor->getKey(),
        ])->save();
        foreach ($from->lines as $line) {
            $copy->lines()->create($line->only(['position', 'description', 'quantity', 'unit_price', 'line_total']));
        }

        return $copy;
    }

    /** @param array<string, mixed> $data */
    private function fillAndSave(BillingDocument $document, array $data): void
    {
        $totals = $this->calculator->calculate($data['lines'], $data['discount'] ?? null, $data['service_charge'] ?? null, $data['vat_rate'] ?? null);
        $lines = $totals['lines'];
        unset($totals['lines'], $data['lines']);

        $document->fill($data)->forceFill($totals)->save();
        $document->lines()->delete();
        $document->lines()->createMany($lines);
        $document->unsetRelation('lines');
    }

    /** Payments received on a cancelled invoice follow the customer to its replacement. */
    private function movePayments(BillingDocument $invoice, User $actor): void
    {
        $replaced = $invoice->replaces;
        if ($replaced === null) {
            return;
        }
        foreach ($replaced->invoicePayments()->lockForUpdate()->get() as $payment) {
            if ($payment->currency !== $invoice->currency) {
                throw ValidationException::withMessages(['document' => __('The new invoice must use the same currency as the payments already received.')]);
            }
            $payment->forceFill(['invoice_id' => $invoice->getKey()])->save();
            $this->activity->record($actor, 'payment.moved_to_invoice', $payment, [
                'reference' => $payment->reference, 'from' => (string) $replaced->number, 'to' => (string) $invoice->number,
            ]);
        }
    }

    private function markEnquiryQuoted(BillingDocument $document): void
    {
        $source = $document->source;
        if ($source instanceof ServiceEnquiry && in_array($source->status, [ServiceEnquiry::STATUS_NEW, ServiceEnquiry::STATUS_CONTACTED], true)) {
            $source->forceFill(['status' => ServiceEnquiry::STATUS_QUOTATION_SENT])->save();
        }
    }

    private function requireTotal(BillingDocument $document): void
    {
        $this->require(Money::of($document->total)->isPositive(), __('The total must be more than zero.'));
    }

    /** @param Closure(BillingDocument): void $step */
    private function change(BillingDocument $document, Closure $step): BillingDocument
    {
        DB::transaction(function () use ($document, $step): void {
            $locked = BillingDocument::query()->lockForUpdate()->findOrFail($document->getKey());
            $step($locked);
            $document->setRawAttributes($locked->getAttributes(), true)->setRelations([]);
        }, self::ATTEMPTS);

        return $document;
    }

    private function require(bool $condition, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['document' => $message]);
        }
    }

    /** @param array<string, scalar|null> $properties */
    private function log(?User $actor, string $action, BillingDocument $document, array $properties = []): void
    {
        $this->activity->record($actor, $document->type.'.'.$action, $document, ['number' => $document->displayNumber(), ...$properties]);
    }
}
