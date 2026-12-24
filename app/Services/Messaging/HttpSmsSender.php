<?php

namespace App\Services\Messaging;

use App\Contracts\Messaging\SmsSender;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * SMS through a provider with a simple HTTP POST interface. The address, field names
 * and success answer come from config/messaging.php, because no provider is chosen yet.
 */
class HttpSmsSender implements SmsSender
{
    public function isConfigured(): bool
    {
        return (bool) config('messaging.sms.enabled') && $this->missing() === [];
    }

    /** @return list<string> */
    public function missing(): array
    {
        $config = (array) config('messaging.sms');

        return array_values(array_filter([
            str_starts_with((string) $config['endpoint'], 'https://') ? null : 'SMS_ENDPOINT',
            filled($config['api_key']) ? null : 'SMS_API_KEY',
            // Without it a refused message would look like a sent one.
            filled($config['success_value']) ? null : 'SMS_SUCCESS_VALUE',
        ]));
    }

    public function send(string $to, string $message): bool
    {
        $config = (array) config('messaging.sms');
        parse_str((string) $config['extra'], $payload);
        $payload[$config['fields']['to']] = match ($config['number_format']) {
            '+8801' => $to,
            '01' => '0'.substr($to, 4),
            default => ltrim($to, '+'),
        };
        $payload[$config['fields']['message']] = $message;
        if (filled($config['sender_id'])) {
            $payload[$config['fields']['sender']] = $config['sender_id'];
        }

        $request = Http::connectTimeout(5)->timeout(20)->withoutRedirecting()->acceptJson();
        $request = $config['format'] === 'json' ? $request->asJson() : $request->asForm();
        if ($config['key_in'] === 'bearer') {
            $request = $request->withToken((string) $config['api_key']);
        } else {
            $payload[$config['fields']['key']] = $config['api_key'];
        }

        try {
            $response = $request->post((string) $config['endpoint'], $payload);
        } catch (ConnectionException $exception) {
            throw MessagingException::connection($exception->getMessage());
        }

        if (! $response->successful()) {
            throw new MessagingException('The SMS provider answered with HTTP '.$response->status().'.', in_array($response->status(), [429, 503], true));
        }
        $answer = blank($config['success_field'])
            ? Str::substr(trim($response->body()), 0, mb_strlen((string) $config['success_value']))
            : data_get($response->json(), (string) $config['success_field']);
        if (! is_scalar($answer) || mb_strtolower(is_bool($answer) ? ($answer ? 'true' : 'false') : (string) $answer) !== mb_strtolower((string) $config['success_value'])) {
            throw new MessagingException('The SMS provider refused the message (code '.(is_scalar($answer) ? Str::limit((string) preg_replace('/[^A-Za-z0-9_-]/', '', (string) $answer), 20, '') : 'unknown').').');
        }

        return true;
    }
}
