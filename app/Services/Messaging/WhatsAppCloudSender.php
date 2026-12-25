<?php

namespace App\Services\Messaging;

use App\Contracts\Messaging\WhatsAppSender;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Meta WhatsApp Cloud API, approved templates only.
 *
 * https://developers.facebook.com/docs/whatsapp/cloud-api/guides/send-message-templates
 */
class WhatsAppCloudSender implements WhatsAppSender
{
    /** Temporary errors in Meta's error code list. Everything else stays failed. */
    private const RETRY_CODES = [1, 2, 4, 80007, 130429, 131000, 131016, 131056, 131057, 133004, 2494100];

    public function isConfigured(): bool
    {
        return (bool) config('messaging.whatsapp.enabled') && $this->missing() === [];
    }

    /** @return list<string> */
    public function missing(): array
    {
        return array_values(array_filter([
            filled(config('messaging.whatsapp.token')) ? null : 'WHATSAPP_TOKEN',
            preg_match('/^\d+$/', (string) config('messaging.whatsapp.phone_number_id')) === 1 ? null : 'WHATSAPP_PHONE_NUMBER_ID',
        ]));
    }

    /** @param list<string> $parameters */
    public function sendTemplate(string $to, string $template, array $parameters = [], string $language = 'bn'): bool
    {
        $config = (array) config('messaging.whatsapp');
        $body = [
            'messaging_product' => 'whatsapp', 'recipient_type' => 'individual', 'to' => $to, 'type' => 'template',
            'template' => [
                'name' => $template,
                'language' => ['code' => $config['languages'][$language] ?? $language],
                'components' => $parameters === [] ? [] : [['type' => 'body', 'parameters' => array_map(fn (string $value): array => ['type' => 'text', 'text' => $value], array_values($parameters))]],
            ],
        ];

        try {
            $response = Http::connectTimeout(5)->timeout(20)->withoutRedirecting()->withToken((string) $config['token'])->acceptJson()->asJson()
                ->post("https://graph.facebook.com/{$config['version']}/{$config['phone_number_id']}/messages", $body);
        } catch (ConnectionException $exception) {
            throw MessagingException::connection($exception->getMessage());
        }

        if ($response->successful() && filled($response->json('messages.0.id'))) {
            return true;
        }
        $code = (int) $response->json('error.code');

        throw new MessagingException('WhatsApp refused the message (code '.$code.', HTTP '.$response->status().').', in_array($code, self::RETRY_CODES, true));
    }
}
