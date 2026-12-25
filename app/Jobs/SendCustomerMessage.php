<?php

namespace App\Jobs;

use App\Contracts\Messaging\SmsSender;
use App\Contracts\Messaging\WhatsAppSender;
use App\Models\MessageDelivery;
use App\Services\Messaging\MessageSettings;
use App\Services\Messaging\MessagingException;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Sends one logged message. The payload holds the phone number, so it is encrypted.
 * A job that dies while sending is not sent again: a missing message is better than two.
 */
class SendCustomerMessage implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 45;

    /** @param array<string, string> $values */
    public function __construct(public MessageDelivery $delivery, public string $phone, public string $locale, public array $values)
    {
        $this->afterCommit();
    }

    public function handle(MessageSettings $settings, SmsSender $sms, WhatsAppSender $whatsApp): void
    {
        $claimed = MessageDelivery::query()->whereKey($this->delivery->getKey())->where('status', MessageDelivery::QUEUED)
            ->update(['status' => MessageDelivery::SENDING, 'attempts' => $this->delivery->attempts + 1, 'updated_at' => now()]);
        if ($claimed !== 1) {
            return;
        }
        $delivery = $this->delivery->refresh();
        $contact = $delivery->contact;
        if ($contact === null || ! $contact->allowsMessages()) {
            $delivery->update(['status' => MessageDelivery::SKIPPED, 'error' => 'The customer stopped these messages.']);

            return;
        }

        try {
            $stopUrl = route('messages.preferences', $contact->token);
            $accepted = $delivery->channel === MessageDelivery::SMS
                ? $sms->send($this->phone, $settings->smsText($delivery->event, $this->locale, $this->values, $stopUrl))
                : $whatsApp->sendTemplate($this->phone, $settings->event($delivery->event)['template'], $this->templateParameters($settings, $stopUrl), $this->locale);
            $delivery->update($accepted ? ['status' => MessageDelivery::SENT, 'sent_at' => now(), 'error' => null] : ['status' => MessageDelivery::FAILED, 'error' => 'The provider did not accept the message.']);
        } catch (MessagingException $exception) {
            $retry = $exception->canRetry && $delivery->attempts < $this->tries && $this->job !== null && $this->job->getConnectionName() !== 'sync';
            $delivery->update(['status' => $retry ? MessageDelivery::QUEUED : MessageDelivery::FAILED, 'error' => $exception->getMessage()]);
            if ($retry) {
                $this->release($delivery->attempts === 1 ? 60 : 600);
            }
        } catch (Throwable $exception) {
            // Only the type: the text could hold the number or the message.
            $delivery->update(['status' => MessageDelivery::FAILED, 'error' => 'Unexpected error: '.class_basename($exception)]);
        }
    }

    /** @return list<string> Values in template order, then the opt-out link. */
    private function templateParameters(MessageSettings $settings, string $stopUrl): array
    {
        $values = array_map(fn (string $name): string => trim((string) preg_replace('/\s+/u', ' ', $this->values[$name] ?? '')) ?: '-', $settings->event($this->delivery->event)['values']);

        return [...$values, $stopUrl];
    }
}
