<?php

namespace App\Observers;

use App\Enums\StudentApplicationStatus;
use App\Models\Appointment;
use App\Models\BillingDocument;
use App\Models\FlightEnquiry;
use App\Models\MessageContact;
use App\Models\MoneyReceipt;
use App\Models\PaymentRefund;
use App\Models\ServiceEnquiry;
use App\Models\StudentApplication;
use App\Models\StudentEnquiry;
use App\Services\Billing\Money;
use App\Services\Messaging\CustomerMessenger;
use App\Services\Messaging\MessageRecipient;
use App\Services\PhoneNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Turns saved changes into customer updates, wherever the change was made. It works
 * after the database commit and swallows every error, so a message problem can never
 * undo or stop a payment, a refund or a status change.
 */
class CustomerMessageObserver
{
    /** @var list<class-string<Model>> */
    public const MODELS = [
        ServiceEnquiry::class, StudentEnquiry::class, FlightEnquiry::class, StudentApplication::class,
        Appointment::class, BillingDocument::class, MoneyReceipt::class, PaymentRefund::class,
    ];

    public function created(Model $record): void
    {
        if ($record instanceof ServiceEnquiry || $record instanceof StudentEnquiry || $record instanceof FlightEnquiry) {
            // The person ticks the consent box on every website form. An agent ticks it for someone else.
            $consented = ! request()->routeIs('agent.*') && ($record instanceof FlightEnquiry || $record->consented_at !== null);
            $locale = app()->getLocale();
            $this->later(function () use ($record, $consented, $locale): void {
                if ($consented) {
                    $phone = PhoneNumber::e164(MessageRecipient::of($record)->phone);
                    $phone === null ?: MessageContact::forPhone($phone)->recordConsent('website_form', $locale);
                }
                // A booking makes an enquiry too; its own message is enough.
                if (! $record instanceof StudentEnquiry || ! Appointment::query()->where('student_enquiry_id', $record->getKey())->exists()) {
                    $this->send('enquiry_received', $record, ['reference' => $record->reference], $record->reference, 'created');
                }
            });
        }
        if ($record instanceof Appointment && $record->status === Appointment::STATUS_CONFIRMED) {
            $this->later(fn () => $this->appointment($record, 'booked'));
        }
        if ($record instanceof MoneyReceipt) {
            $this->later(function () use ($record): void {
                // A receipt made today for an old payment is not news.
                if ($record->payment?->verified_at?->gt(now()->subDay())) {
                    $this->send('payment_received', $record, ['amount' => Money::format($record->amount, $record->currency), 'number' => $record->number], $record->number, 'created');
                }
            });
        }
    }

    public function updated(Model $record): void
    {
        $movedAppointment = $record instanceof Appointment && $record->wasChanged('scheduled_at');
        if (! $record->wasChanged('status') && ! $movedAppointment) {
            return;
        }
        $status = $record->status;
        $changedAt = (string) now()->getTimestamp();

        match (true) {
            $record instanceof BillingDocument => $this->billing($record, $status),
            $record instanceof PaymentRefund => $status !== PaymentRefund::PAID ?: $this->later(fn () => $this->send('refund_paid', $record, ['amount' => Money::format($record->amount, $record->currency), 'reference' => $record->reference], $record->reference, 'paid')),
            $record instanceof Appointment => ! in_array($status, [Appointment::STATUS_CONFIRMED, Appointment::STATUS_CANCELLED], true)
                ?: $this->later(fn () => $this->appointment($record, $status === Appointment::STATUS_CANCELLED ? 'cancelled' : ($movedAppointment ? 'changed' : 'confirmed'))),
            $record instanceof StudentApplication => $this->later(fn () => $this->send('application_status', $record, [
                'reference' => $record->reference, 'status' => ($status instanceof StudentApplicationStatus ? $status : StudentApplicationStatus::from($status))->label(),
            ], $record->reference, $record->getRawOriginal('status').$changedAt)),
            $record instanceof ServiceEnquiry, $record instanceof FlightEnquiry => $this->later(fn () => $this->enquiryStatus($record, (string) $status, $changedAt)),
            default => null,
        };
    }

    private function billing(BillingDocument $document, string $status): void
    {
        $event = match (true) {
            $document->isQuotation() && $status === BillingDocument::SENT => 'quotation_sent',
            $document->isInvoice() && $status === BillingDocument::ISSUED => 'invoice_sent',
            default => null,
        };
        if ($event === null) {
            return;
        }
        $this->later(function () use ($document, $event): void {
            $date = $document->isQuotation() ? $document->valid_until : $document->due_date;
            $this->send($event, $document, [
                'number' => $document->displayNumber(), 'amount' => Money::format($document->total, $document->currency), 'date' => $this->date($date),
            ], $document->displayNumber(), $event);
        });
    }

    private function appointment(Appointment $appointment, string $change): void
    {
        $this->send('appointment', $appointment, ['status' => $change, 'when' => $appointment->scheduled_at->format('d/m/Y g:i A')], 'Appointment '.$appointment->getKey(), $change.$appointment->scheduled_at->getTimestamp());
    }

    private function enquiryStatus(ServiceEnquiry|FlightEnquiry $enquiry, string $status, string $changedAt): void
    {
        // "Quotation sent" has its own message when a real quotation went out.
        if ($status === ServiceEnquiry::STATUS_QUOTATION_SENT && BillingDocument::query()->whereMorphedTo('source', $enquiry)->where('type', BillingDocument::QUOTATION)->where('sent_at', '>', now()->subMinutes(5))->exists()) {
            return;
        }
        $label = $enquiry instanceof ServiceEnquiry ? $enquiry->statusLabel() : Str::ucfirst(str_replace('_', ' ', $status));
        $this->send('enquiry_status', $enquiry, ['reference' => $enquiry->reference, 'status' => $label], $enquiry->reference, $status.$changedAt);
    }

    /** @param array<string, string> $values */
    private function send(string $event, Model $record, array $values, string $about, string $marker): void
    {
        $recipient = MessageRecipient::of($record);
        if ($recipient !== null) {
            app(CustomerMessenger::class)->send($event, $recipient, $values, $about, $marker);
        }
    }

    private function date(?Carbon $date): string
    {
        return $date?->format('d/m/Y') ?? '-';
    }

    private function later(callable $work): void
    {
        DB::afterCommit(function () use ($work): void {
            try {
                $work();
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }
}
