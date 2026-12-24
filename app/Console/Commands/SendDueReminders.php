<?php

namespace App\Console\Commands;

use App\Models\BillingDocument;
use App\Services\Billing\Money;
use App\Services\Billing\OfficeDate;
use App\Services\Messaging\CustomerMessenger;
use App\Services\Messaging\MessageRecipient;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('app:send-due-reminders')]
#[Description('Queue one SMS or WhatsApp reminder for each invoice that is due soon')]
final class SendDueReminders extends Command
{
    public function handle(CustomerMessenger $messenger): int
    {
        BillingDocument::query()->withBalance()->withDue()
            ->whereDate('due_date', '>=', OfficeDate::today())->whereDate('due_date', '<=', OfficeDate::inDays((int) config('messaging.due_reminder_days')))
            ->eachById(function (BillingDocument $invoice) use ($messenger): void {
                try {
                    $messenger->send('payment_due', MessageRecipient::of($invoice), [
                        'number' => $invoice->displayNumber(), 'amount' => Money::format($invoice->balance()->due, $invoice->currency), 'date' => $invoice->due_date->format('d/m/Y'),
                    ], $invoice->displayNumber(), 'due '.$invoice->due_date->toDateString());
                } catch (Throwable $exception) {
                    report($exception);
                }
            }, 100);

        return self::SUCCESS;
    }
}
