<?php

namespace App\Services\Messaging;

use App\Models\Appointment;
use App\Models\BillingDocument;
use App\Models\FlightEnquiry;
use App\Models\MoneyReceipt;
use App\Models\PaymentRecord;
use App\Models\PaymentRefund;
use App\Models\ServiceEnquiry;
use App\Models\StudentApplication;
use App\Models\StudentEnquiry;
use Illuminate\Database\Eloquent\Model;

/** Name, phone and language of the customer behind a record. */
final class MessageRecipient
{
    public function __construct(public readonly string $name, public readonly ?string $phone, public readonly ?string $locale = null) {}

    public static function of(?Model $record): ?self
    {
        return match (true) {
            $record instanceof BillingDocument => new self($record->customer_name, $record->customer_phone, $record->locale),
            $record instanceof ServiceEnquiry, $record instanceof StudentEnquiry => new self($record->full_name, $record->phone),
            $record instanceof FlightEnquiry => new self($record->contact_name, $record->contact_phone),
            $record instanceof StudentApplication => new self(trim($record->student->first_name.' '.$record->student->last_name), $record->student->phone ?? $record->enquiry?->phone),
            $record instanceof Appointment => self::of($record->application ?? $record->enquiry),
            $record instanceof PaymentRecord => self::of($record->invoice ?? $record->payable),
            $record instanceof MoneyReceipt, $record instanceof PaymentRefund => self::of($record->payment),
            default => null,
        };
    }
}
