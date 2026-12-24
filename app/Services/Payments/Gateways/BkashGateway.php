<?php

namespace App\Services\Payments\Gateways;

use App\Contracts\Payments\OnlinePaymentGateway;
use App\Models\OnlinePayment;
use App\Services\Payments\GatewayException;
use App\Services\Payments\GatewayRefund;
use App\Services\Payments\GatewayResult;
use Brick\Math\BigDecimal;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * bKash tokenized checkout v2 (create, execute, query, refund), following the
 * official bKash developer documentation.
 */
class BkashGateway implements OnlinePaymentGateway
{
    /** The payment was already executed: ask for its state instead of failing. */
    private const ALREADY_DONE = ['2062', '2117', '2068'];

    private const KEYS = ['base_url', 'username', 'password', 'app_key', 'app_secret'];

    public function key(): string
    {
        return 'bkash';
    }

    public function mode(): string
    {
        return config('payments.gateways.bkash.mode') === 'live' ? 'live' : 'sandbox';
    }

    public function label(): string
    {
        return __('bKash');
    }

    public function missing(): array
    {
        $account = $this->account($this->mode());

        return array_values(array_map(
            fn (string $key): string => 'BKASH_'.strtoupper($this->mode().'_'.$key),
            array_filter(self::KEYS, fn (string $key): bool => blank($account[$key] ?? null) || ($key === 'base_url' && ! str_starts_with((string) $account[$key], 'https://'))),
        ));
    }

    public function isConfigured(): bool
    {
        return (bool) config('payments.gateways.bkash.enabled') && $this->missing() === [];
    }

    public function accepts(BigDecimal $amount, string $currency): bool
    {
        return $currency === 'BDT' && $amount->isGreaterThanOrEqualTo(1);
    }

    public function start(OnlinePayment $payment, string $returnUrl): string
    {
        $data = $this->call($payment->mode, '/tokenized-checkout/payment/create', [
            'payerReference' => $payment->reference,
            'callbackURL' => $returnUrl,
            'amount' => (string) $payment->amount,
            'currency' => $payment->currency,
            'intent' => 'sale',
            'merchantInvoiceNumber' => $payment->reference,
        ]);
        $url = (string) ($data['bkashURL'] ?? $data['bKashURL'] ?? '');
        $id = (string) ($data['paymentId'] ?? $data['paymentID'] ?? '');
        if ($id === '' || ! str_starts_with($url, 'https://')) {
            throw new GatewayException('bKash did not open a payment page.');
        }
        $payment->provider_payment_id = Str::substr($id, 0, 191);

        return $url;
    }

    public function confirm(OnlinePayment $payment, array $hints = []): GatewayResult
    {
        if (blank($payment->provider_payment_id)) {
            return new GatewayResult(GatewayResult::FAILED, $payment->reference);
        }

        // Money moves only at "execute", and only after the customer came back with success.
        if (($hints['status'] ?? null) === 'success') {
            try {
                $result = $this->result($this->call($payment->mode, '/tokenized-checkout/payment/execute', ['paymentId' => $payment->provider_payment_id]));
                if ($result->status === GatewayResult::PAID) {
                    return $result;
                }
            } catch (GatewayException $exception) {
                if (! $exception->uncertain && ! in_array($exception->providerCode, self::ALREADY_DONE, true)) {
                    return new GatewayResult(GatewayResult::FAILED, $payment->reference, note: $exception->getMessage());
                }
            }
        }

        $result = $this->result($this->call($payment->mode, '/tokenized-checkout/query/payment', ['paymentId' => $payment->provider_payment_id]));
        if ($result->status === GatewayResult::PAID) {
            return $result;
        }

        return new GatewayResult(match ($hints['status'] ?? null) {
            'failure' => GatewayResult::FAILED,
            'cancel' => GatewayResult::CANCELLED,
            default => GatewayResult::PENDING,
        }, $payment->reference);
    }

    public function refund(OnlinePayment $payment, BigDecimal $amount, string $refundReference): GatewayRefund
    {
        $data = $this->call($payment->mode, '/tokenized-checkout/refund/payment/transaction', [
            'paymentId' => $payment->provider_payment_id,
            'trxId' => $payment->provider_transaction_id,
            'refundAmount' => (string) $amount->toScale(2),
            'sku' => (string) $payment->invoice->number,
            'reason' => 'Refund '.$refundReference,
        ]);
        $id = (string) ($data['refundTrxId'] ?? '');
        if ($id === '') {
            throw new GatewayException('bKash did not confirm the refund.', uncertain: true);
        }

        return new GatewayRefund($id, ($data['refundTransactionStatus'] ?? null) === 'Completed', (string) ($data['refundAmount'] ?? ''));
    }

    public function refundStatus(OnlinePayment $payment, string $providerRefundId): GatewayRefund
    {
        $data = $this->call($payment->mode, '/tokenized-checkout/refund/payment/status', [
            'paymentId' => $payment->provider_payment_id, 'trxId' => $payment->provider_transaction_id,
        ]);
        foreach ((array) ($data['refundTransactions'] ?? []) as $refund) {
            if (is_array($refund) && ($refund['refundTrxId'] ?? null) === $providerRefundId) {
                return new GatewayRefund($providerRefundId, ($refund['refundTransactionStatus'] ?? null) === 'Completed', (string) ($refund['refundAmount'] ?? ''));
            }
        }

        return new GatewayRefund($providerRefundId, false, note: 'bKash does not list this refund.');
    }

    /** bKash confirms through the callback and the query API; no webhook is accepted. */
    public function verifyWebhook(Request $request): ?array
    {
        return null;
    }

    /** True when bKash accepts the keys. Used by the connection test. */
    public function canSignIn(): bool
    {
        try {
            return $this->token($this->mode()) !== '';
        } catch (GatewayException) {
            return false;
        }
    }

    /** @param array<string, mixed> $data */
    private function result(array $data): GatewayResult
    {
        return new GatewayResult(
            ($data['transactionStatus'] ?? null) === 'Completed' ? GatewayResult::PAID : GatewayResult::PENDING,
            (string) ($data['merchantInvoiceNumber'] ?? $data['merchantInvoice'] ?? ''),
            (string) ($data['trxId'] ?? $data['trxID'] ?? ''),
            (string) ($data['amount'] ?? ''),
            strtoupper((string) ($data['currency'] ?? '')),
            'bKash',
        );
    }

    /**
     * bKash allows only two token calls an hour, so the token is shared through
     * the cache (encrypted) and one process at a time asks for a new one.
     */
    private function token(string $mode): string
    {
        $cached = fn (string $name): ?string => is_string($value = Cache::get('bkash:'.$mode.':'.$name)) ? rescue(fn () => Crypt::decryptString($value), null, false) : null;
        if (($token = $cached('id')) !== null) {
            return $token;
        }

        try {
            return Cache::lock('bkash:'.$mode.':token', 40)->block(35, fn (): string => $cached('id') ?? $this->newToken($mode, $cached('refresh')));
        } catch (LockTimeoutException) {
            throw new GatewayException('bKash sign-in is busy. Try again.');
        }
    }

    private function newToken(string $mode, ?string $refresh): string
    {
        $account = $this->account($mode);
        $keys = ['app_key' => $account['app_key'] ?? null, 'app_secret' => $account['app_secret'] ?? null];
        $data = $this->post($mode, $refresh === null ? '/tokenized-checkout/auth/grant-token' : '/tokenized-checkout/auth/refresh-token', [
            ...$keys, ...($refresh === null ? [] : ['refresh_token' => $refresh]),
        ], ['username' => (string) ($account['username'] ?? ''), 'password' => (string) ($account['password'] ?? '')]);

        $token = (string) ($data['id_token'] ?? '');
        if ($token === '') {
            Cache::forget('bkash:'.$mode.':refresh');
            throw new GatewayException('bKash did not accept the merchant keys.');
        }
        Cache::put('bkash:'.$mode.':id', Crypt::encryptString($token), max(60, (int) ($data['expires_in'] ?? 3600) - 300));
        if (filled($data['refresh_token'] ?? null)) {
            Cache::put('bkash:'.$mode.':refresh', Crypt::encryptString((string) $data['refresh_token']), now()->addDays(28));
        }

        return $token;
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function call(string $mode, string $path, array $body): array
    {
        $prefix = trim((string) config('payments.gateways.bkash.authorization_prefix'));

        return $this->post($mode, $path, $body, [
            'Authorization' => trim($prefix.' '.$this->token($mode)),
            'X-App-Key' => (string) ($this->account($mode)['app_key'] ?? ''),
        ]);
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  array<string, string>  $headers
     * @return array<string, mixed>
     */
    private function post(string $mode, string $path, array $body, array $headers): array
    {
        $base = rtrim((string) ($this->account($mode)['base_url'] ?? ''), '/');
        if (! str_starts_with($base, 'https://')) {
            throw new GatewayException('The bKash address is not set.');
        }
        try {
            $response = Http::acceptJson()->withHeaders($headers)->connectTimeout(10)->timeout(30)->withoutRedirecting()->post($base.$path, $body);
        } catch (ConnectionException) {
            throw new GatewayException('bKash could not be reached.', uncertain: true);
        }

        $data = $response->json();
        $code = is_array($data) ? (string) ($data['externalCode'] ?? $data['internalCode'] ?? '') : '';
        if (! $response->successful() || ! is_array($data) || $code !== '') {
            throw new GatewayException('bKash returned an error ('.($code !== '' ? 'code '.Str::substr($code, 0, 20) : 'HTTP '.$response->status()).').', uncertain: $response->serverError(), providerCode: $code !== '' ? $code : null);
        }

        return $data;
    }

    /** @return array<string, mixed> */
    private function account(string $mode): array
    {
        return (array) config('payments.gateways.bkash.'.($mode === 'live' ? 'live' : 'sandbox'));
    }
}
