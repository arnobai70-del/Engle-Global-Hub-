<?php

namespace App\Notifications;

use App\Models\BillingDocument;
use App\Services\Billing\BillingPdf;
use App\Services\Billing\Money;
use App\Services\Payments\OnlinePaymentDesk;
use App\Services\SiteFacts;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Emails a quotation or invoice PDF to the customer.
 */
class BillingDocumentSent extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public BillingDocument $document)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $company = app(SiteFacts::class)->companyName();
        $values = ['number' => $this->document->displayNumber(), 'company' => $company, 'total' => Money::format($this->document->total, $this->document->currency)];

        $payUrl = $this->document->isInvoice() && app(OnlinePaymentDesk::class)->canPay($this->document) ? OnlinePaymentDesk::payUrl($this->document) : null;

        return (new MailMessage)
            ->subject($this->document->isQuotation() ? __('Quotation :number from :company', $values) : __('Invoice :number from :company', $values))
            ->greeting(__('Dear :name,', ['name' => $this->document->customer_name]))
            ->line($this->document->isQuotation() ? __('Your quotation :number is attached. Total: :total.', $values) : __('Your invoice :number is attached. Total: :total.', $values))
            ->when($payUrl !== null, fn (MailMessage $mail): MailMessage => $mail->action(__('Pay online'), (string) $payUrl))
            ->line(__('Reply to this email or call us if you have a question.'))
            ->salutation($company)
            ->attachData(app(BillingPdf::class)->document($this->document), BillingPdf::fileName($this->document), ['mime' => 'application/pdf']);
    }
}
