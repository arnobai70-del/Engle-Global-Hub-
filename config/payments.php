<?php

use App\Services\Payments\Gateways\BkashGateway;
use App\Services\Payments\Gateways\SslCommerzGateway;
use App\Services\Payments\UnavailablePaymentGateway;

return [
    /*
     * Single adapter bound to the PaymentGateway contract. The gateways below
     * are used for invoice payments; this one stays closed unless a developer
     * binds an extra webhook-only adapter.
     */
    'gateway' => UnavailablePaymentGateway::class,

    /*
     * Online gateways for invoice payments. Any number may be on together. Each
     * is off until it is enabled and its keys for the chosen mode are set.
     * Sandbox and live keys are separate, and sandbox is the default. A sandbox
     * gateway is never offered in production: test money must not settle a real
     * invoice. A direct Nagad adapter can be added here later as another entry.
     */
    'gateways' => [
        'sslcommerz' => [
            'adapter' => SslCommerzGateway::class,
            'enabled' => (bool) env('SSLCOMMERZ_ENABLED', false),
            'mode' => env('SSLCOMMERZ_MODE', 'sandbox'),
            // Only changes the button text. Nagad must also be active on the SSLCommerz merchant account.
            'nagad' => (bool) env('SSLCOMMERZ_NAGAD_ENABLED', false),
            'sandbox' => [
                'base_url' => 'https://sandbox.sslcommerz.com',
                'store_id' => env('SSLCOMMERZ_SANDBOX_STORE_ID'),
                'store_password' => env('SSLCOMMERZ_SANDBOX_STORE_PASSWORD'),
            ],
            'live' => [
                'base_url' => 'https://securepay.sslcommerz.com',
                'store_id' => env('SSLCOMMERZ_LIVE_STORE_ID'),
                'store_password' => env('SSLCOMMERZ_LIVE_STORE_PASSWORD'),
            ],
        ],

        'bkash' => [
            'adapter' => BkashGateway::class,
            'enabled' => (bool) env('BKASH_ENABLED', false),
            'mode' => env('BKASH_MODE', 'sandbox'),
            // bKash samples send the bare token; set "Bearer" only if bKash tells you to.
            'authorization_prefix' => env('BKASH_AUTHORIZATION_PREFIX', ''),
            'sandbox' => [
                'base_url' => 'https://tokenized.sandbox.bka.sh/v2',
                'username' => env('BKASH_SANDBOX_USERNAME'),
                'password' => env('BKASH_SANDBOX_PASSWORD'),
                'app_key' => env('BKASH_SANDBOX_APP_KEY'),
                'app_secret' => env('BKASH_SANDBOX_APP_SECRET'),
            ],
            'live' => [
                // Not in the public documentation: bKash gives it with the live keys.
                'base_url' => env('BKASH_LIVE_BASE_URL'),
                'username' => env('BKASH_LIVE_USERNAME'),
                'password' => env('BKASH_LIVE_PASSWORD'),
                'app_key' => env('BKASH_LIVE_APP_KEY'),
                'app_secret' => env('BKASH_LIVE_APP_SECRET'),
            ],
        ],
    ],

    /* How long a payment link sent to a customer works. */
    'link_days' => max(1, (int) env('PAYMENT_LINK_DAYS', 7)),

    /* An unfinished online payment is given up after this many hours. */
    'pending_hours' => 25,
];
