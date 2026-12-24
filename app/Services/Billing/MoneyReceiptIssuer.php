<?php

namespace App\Services\Billing;

use App\Models\BillingDocument;
use App\Models\MoneyReceipt;
use App\Models\PaymentRecord;
use App\Models\User;
use App\Services\ActivityRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Gives a verified payment its money receipt, once.
 */
class MoneyReceiptIssuer
{
    public function __construct(private ActivityRecorder $activity, private DocumentNumbers $numbers, private BillingSource $sources) {}

    /**
     * @throws ValidationException when the payment is not verified
     */
    public function issue(PaymentRecord $payment, ?User $actor): MoneyReceipt
    {
        return DB::transaction(function () use ($payment, $actor): MoneyReceipt {
            $locked = PaymentRecord::query()->lockForUpdate()->findOrFail($payment->getKey());
            if ($locked->status !== PaymentRecord::STATUS_VERIFIED) {
                throw ValidationException::withMessages(['status' => __('A money receipt needs a verified payment.')]);
            }
            $existing = $locked->moneyReceipt;
            if ($existing !== null) {
                return $existing;
            }

            $invoice = $locked->invoice;
            $payable = $locked->payable;
            $receipt = MoneyReceipt::query()->create([
                'number' => $this->numbers->next(DocumentNumbers::RECEIPT),
                'payment_record_id' => $locked->getKey(),
                'invoice_number' => $invoice?->number,
                'customer_name' => $invoice?->customer_name ?? match (true) {
                    $payable === null => __('Customer'),
                    $payable instanceof BillingDocument => $payable->customer_name,
                    default => $this->sources->prefill($payable)['customer_name'],
                },
                'locale' => $invoice?->locale ?? 'en',
                'amount' => $locked->amount,
                'currency' => $locked->currency,
                'issued_on' => OfficeDate::today(),
                'issued_by_user_id' => $actor?->getKey(),
            ]);
            $this->activity->record($actor, 'money_receipt.issued', $receipt, ['number' => $receipt->number, 'payment' => $locked->reference]);

            return $receipt;
        }, 3);
    }
}
