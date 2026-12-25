<?php

namespace App\Services\Messaging;

use App\Contracts\Messaging\SmsSender;
use App\Contracts\Messaging\WhatsAppSender;
use App\Jobs\SendCustomerMessage;
use App\Models\MessageContact;
use App\Models\MessageDelivery;
use App\Services\PhoneNumber;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

/**
 * Queues SMS and WhatsApp updates. Each message is written to the delivery log
 * under a unique key first, so the same update can never go out twice.
 */
class CustomerMessenger
{
    public function __construct(private MessageSettings $settings, private SmsSender $sms, private WhatsAppSender $whatsApp) {}

    /**
     * @param  array<string, string>  $values
     * @param  string  $marker  Tells this update apart from an earlier one, for example the new status and its time.
     */
    public function send(string $event, MessageRecipient $recipient, array $values, string $about, string $marker): void
    {
        foreach ([MessageDelivery::SMS => $this->sms, MessageDelivery::WHATSAPP => $this->whatsApp] as $channel => $sender) {
            if (! $this->settings->isOn($event, $channel) || ! $sender->isConfigured()) {
                continue;
            }
            $phone = PhoneNumber::e164($recipient->phone);
            $contact = $phone === null ? null : MessageContact::findByPhone($phone);
            $reason = $this->reasonNotToSend($channel, $phone, $contact);

            try {
                $delivery = MessageDelivery::query()->create([
                    'message_contact_id' => $contact?->getKey(), 'event' => $event, 'channel' => $channel,
                    'recipient' => $phone === null ? '—' : MessageDelivery::mask($phone), 'about' => Str::limit($about, 60, ''),
                    'dedupe_key' => hash('sha256', implode('|', [$event, $channel, $about, $marker])),
                    'status' => $reason === null ? MessageDelivery::QUEUED : MessageDelivery::SKIPPED, 'error' => $reason,
                ]);
            } catch (UniqueConstraintViolationException) {
                continue;
            }
            if ($reason === null) {
                $locale = ($recipient->locale ?? $contact->locale) === 'en' ? 'en' : 'bn';
                if (isset($values['status'])) {
                    $values['status'] = __($values['status'], [], $locale);
                }
                SendCustomerMessage::dispatch($delivery, $phone, $locale, ['name' => self::safeName($recipient->name) ?? __('Customer', [], $locale), ...$values]);
            }
        }
    }

    private function reasonNotToSend(string $channel, ?string $phone, ?MessageContact $contact): ?string
    {
        return match (true) {
            $phone === null => 'The phone number is not usable.',
            $channel === MessageDelivery::SMS && preg_match('/^\+8801[3-9]\d{8}$/', $phone) !== 1 => 'SMS goes to Bangladeshi mobile numbers only.',
            $contact?->opted_out_at !== null => 'The customer stopped these messages.',
            $contact === null || ! $contact->allowsMessages() => 'No consent is recorded for this number.',
            MessageDelivery::query()->where('message_contact_id', $contact->getKey())->where('status', '!=', MessageDelivery::SKIPPED)
                ->where('created_at', '>', now()->subDay())->count() >= (int) config('messaging.daily_limit_per_number') => 'Daily limit for one number reached.',
            default => null,
        };
    }

    /** A name typed in a public form must not carry a link or advert to someone else's phone. */
    private static function safeName(string $name): ?string
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', $name));

        return $name !== '' && mb_strlen($name) <= 60 && preg_match('/^[\p{L}\p{M}\x{200C}\x{200D} .\'-]+$/u', $name) === 1 && preg_match('/\.\p{L}/u', str_replace(['Md.', 'Mr.', 'Ms.', 'Dr.'], '', $name)) !== 1
            ? Str::limit($name, 30, '')
            : null;
    }
}
