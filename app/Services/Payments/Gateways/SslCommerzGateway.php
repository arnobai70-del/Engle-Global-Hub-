<?php

namespace App\Services\Payments\Gateways;

use App\Contracts\Payments\OnlinePaymentGateway;
use App\Models\OnlinePayment;
use App\Services\Payments\GatewayException;
use App\Services\Payments\GatewayRefund;
use App\Services\Payments\GatewayResult;
use App\Services\SettingService;
use App\Services\SiteFacts;
use Brick\Math\BigDecimal;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * SSLCommerz hosted payment page (API v4). Endpoints and fields follow the
 * official SSLCommerz libraries. Nagad, cards and other wallets appear on the
 * hosted page when they are active on the merchant account.
 */
class SslCommerzGateway implements OnlinePaymentGateway
{
    private const VALIDATION = '/validator/api/validationserverAPI.php';

    private const TRANSACTION = '/validator/api/merchantTransIDvalidationAPI.php';

    public function __construct(private SiteFacts $facts, private SettingService $settings) {}

    public function key(): string
    {
        return 'sslcommerz';
    }

    public function mode(): string
    {
        return config('payments.gateways.sslcommerz.mode') === 'live' ? 'live' : 'sandbox';
    }

    public function label(): string
    {
        return config('payments.gateways.sslcommerz.nagad') ? __('Card, Nagad, mobile or internet banking') : __('Card, mobile or internet banking');
    }

    public function missing(): array
    {
        $settings = $this->account($this->mode());

        return array_values(array_filter([
            blank($settings['store_id'] ?? null) ? 'SSLCOMMERZ_'.strtoupper($this->mode()).'_STORE_ID' : null,
            blank($settings['store_password'] ?? null) ? 'SSLCOMMERZ_'.strtoupper($this->mode()).'_STORE_PASSWORD' : null,
        ]));
    }

    public function isConfigured(): bool
    {
        return (bool) config('payments.gateways.sslcommerz.enabled') && $this->missing() === [];
    }

    public function accepts(BigDecimal $amount, string $currency): bool
    {
        return $currency === 'BDT' && $amount->isGreaterThanOrEqualTo(10) && $amount->isLessThanOrEqualTo(500000);
    }

    public function start(OnlinePayment $payment, string $returnUrl): string
    {
        $account = $this->account($payment->mode);
        $invoice = $payment->invoice;
        $companyEmail = (string) ($this->settings->get('contact', 'email') ?: 'info@eagleglobalhub.com');
        $data = $this->send(fn () => $this->http()->asForm()->post($account['base_url'].'/gwprocess/v4/api.php', [
            'store_id' => $account['store_id'], 'store_passwd' => $account['store_password'],
            'total_amount' => (string) $payment->amount, 'currency' => $payment->currency, 'tran_id' => $payment->reference,
            'success_url' => $returnUrl.'?result=success', 'fail_url' => $returnUrl.'?result=failed', 'cancel_url' => $returnUrl.'?result=cancelled',
            'ipn_url' => route('api.webhooks.payments', $this->key()),
            'emi_option' => 0,
            'cus_name' => Str::substr($invoice->customer_name, 0, 50),
            // SSLCommerz requires these; the office details stand in when the customer gave none.
            'cus_email' => Str::substr($invoice->customer_email ?: $companyEmail, 0, 50),
            'cus_phone' => Str::substr($invoice->customer_phone ?: (string) $this->facts->phoneE164(), 0, 20),
            'cus_add1' => Str::substr($invoice->customer_address ?: 'Dhaka', 0, 50), 'cus_city' => 'Dhaka', 'cus_postcode' => '1212', 'cus_country' => 'Bangladesh',
            'shipping_method' => 'NO', 'num_of_item' => 1,
            'product_name' => 'Invoice '.$invoice->number, 'product_category' => 'service', 'product_profile' => 'non-physical-goods',
        ]));

        $url = (string) ($data['GatewayPageURL'] ?? '');
        if (strtoupper((string) ($data['status'] ?? '')) !== 'SUCCESS' || ! str_starts_with($url, 'https://')) {
            throw new GatewayException('SSLCommerz did not open a payment page.');
        }
        $payment->provider_payment_id = Str::substr((string) ($data['sessionkey'] ?? ''), 0, 191) ?: null;

        return $url;
    }

    public function confirm(OnlinePayment $payment, array $hints = []): GatewayResult
    {
        $validationId = $hints['val_id'] ?? null;
        if (blank($validationId)) {
            $validationId = $this->findValidationId($this->transaction($payment, ['tran_id' => $payment->reference]));
        }
        if (blank($validationId)) {
            return new GatewayResult(match (strtoupper((string) ($hints['status'] ?? $hints['result'] ?? ''))) {
                'FAILED', 'UNATTEMPTED', 'EXPIRED' => GatewayResult::FAILED,
                'CANCELLED' => GatewayResult::CANCELLED,
                default => GatewayResult::PENDING,
            }, $payment->reference);
        }

        $account = $this->account($payment->mode);
        $data = $this->send(fn () => $this->http()->get($account['base_url'].self::VALIDATION, [
            'val_id' => $validationId, 'store_id' => $account['store_id'], 'store_passwd' => $account['store_password'], 'v' => 1, 'format' => 'json',
        ]));
        if (! in_array($data['status'] ?? null, ['VALID', 'VALIDATED'], true)) {
            return new GatewayResult(GatewayResult::PENDING, $payment->reference, note: 'SSLCommerz has not validated this payment.');
        }

        if (($data['tran_id'] ?? null) !== $payment->reference && filled($hints['val_id'] ?? null)) {
            // A validation number of some other payment came with the browser: ignore it and look ours up.
            return $this->confirm($payment, array_diff_key($hints, ['val_id' => true]));
        }

        $currency = strtoupper((string) ($data['currency_type'] ?? ''));

        return new GatewayResult(
            GatewayResult::PAID,
            (string) ($data['tran_id'] ?? ''),
            (string) ($data['bank_tran_id'] ?? ''),
            (string) ($currency === 'BDT' ? ($data['amount'] ?? '') : ($data['currency_amount'] ?? '')),
            $currency,
            Str::substr((string) ($data['card_type'] ?? ''), 0, 60) ?: null,
            risky: (string) ($data['risk_level'] ?? '0') === '1',
        );
    }

    public function refund(OnlinePayment $payment, BigDecimal $amount, string $refundReference): GatewayRefund
    {
        $data = $this->transaction($payment, [
            'bank_tran_id' => (string) $payment->provider_transaction_id, 'refund_amount' => (string) $amount->toScale(2),
            'refund_remarks' => 'Refund '.$refundReference, 'refe_id' => $refundReference,
        ]);
        $id = (string) ($data['refund_ref_id'] ?? '');
        if ($id === '') {
            throw new GatewayException('SSLCommerz did not accept the refund.');
        }

        // The words SSLCommerz uses for a finished refund could not be verified, so staff confirm it.
        return new GatewayRefund($id, false, note: 'SSLCommerz status: '.Str::substr((string) ($data['status'] ?? '?'), 0, 40));
    }

    public function refundStatus(OnlinePayment $payment, string $providerRefundId): GatewayRefund
    {
        $data = $this->transaction($payment, ['refund_ref_id' => $providerRefundId]);

        return new GatewayRefund($providerRefundId, false, note: 'SSLCommerz status: '.Str::substr((string) ($data['status'] ?? '?'), 0, 40));
    }

    /** Checks the IPN hash made with the store password. */
    public function verifyWebhook(Request $request): ?array
    {
        $reference = $request->input('tran_id');
        $fields = $request->input('verify_key');
        $signature = $request->input('verify_sign');
        if (! is_string($reference) || ! is_string($fields) || ! is_string($signature)) {
            return null;
        }

        $mode = OnlinePayment::query()->where('gateway', $this->key())->where('reference', $reference)->value('mode') ?? $this->mode();
        $signed = ['store_passwd' => md5((string) ($this->account($mode)['store_password'] ?? ''))];
        foreach (explode(',', $fields) as $field) {
            $value = $request->input($field);
            if (is_string($value)) {
                $signed[$field] = $value;
            }
        }
        // The fields we act on must be part of what was signed.
        if (! isset($signed['tran_id'], $signed['status'])) {
            return null;
        }
        ksort($signed);
        $text = implode('&', array_map(fn (string $key, string $value): string => $key.'='.$value, array_keys($signed), $signed));
        if (! hash_equals(md5($text), $signature)) {
            return null;
        }

        return [
            'id' => Str::substr($reference.':'.$signed['status'].':'.($signed['val_id'] ?? ''), 0, 191),
            'type' => 'ipn.'.Str::lower(Str::substr($signed['status'], 0, 40)),
            'payment_reference' => $reference,
            'status' => $signed['status'],
        ];
    }

    /**
     * @param  array<string, string>  $query
     * @return array<string, mixed>
     */
    private function transaction(OnlinePayment $payment, array $query): array
    {
        $account = $this->account($payment->mode);

        return $this->send(fn () => $this->http()->get($account['base_url'].self::TRANSACTION, [
            ...$query, 'store_id' => $account['store_id'], 'store_passwd' => $account['store_password'], 'v' => 1, 'format' => 'json',
        ]));
    }

    /**
     * Finds the validation number of a successful attempt anywhere in the answer.
     * It is only a pointer: the validation API decides whether it was paid.
     *
     * @param  array<array-key, mixed>  $data
     */
    private function findValidationId(array $data): ?string
    {
        if (in_array($data['status'] ?? null, ['VALID', 'VALIDATED'], true) && is_string($data['val_id'] ?? null) && $data['val_id'] !== '') {
            return $data['val_id'];
        }
        foreach ($data as $value) {
            if (is_array($value) && ($found = $this->findValidationId($value)) !== null) {
                return $found;
            }
        }

        return null;
    }

    /** @return array<string, mixed> */
    private function account(string $mode): array
    {
        return (array) config('payments.gateways.sslcommerz.'.($mode === 'live' ? 'live' : 'sandbox'));
    }

    private function http(): PendingRequest
    {
        return Http::acceptJson()->connectTimeout(10)->timeout(30)->withoutRedirecting();
    }

    /**
     * The store password travels in the address, so the original error is never passed on.
     *
     * @param  callable(): Response  $call
     * @return array<string, mixed>
     */
    private function send(callable $call): array
    {
        try {
            $response = $call();
        } catch (ConnectionException) {
            throw new GatewayException('SSLCommerz could not be reached.', uncertain: true);
        }
        $data = $response->json();
        if (! $response->successful() || ! is_array($data)) {
            throw new GatewayException('SSLCommerz returned an error (HTTP '.$response->status().').', uncertain: $response->serverError());
        }

        return $data;
    }
}
