<?php

namespace App\Services\Payments;

use App\Contracts\Payments\OnlinePaymentGateway;
use App\Services\Feature\FeatureManager;
use Brick\Math\BigDecimal;
use Illuminate\Contracts\Foundation\Application;

/**
 * The online gateways listed in config/payments.php.
 */
class PaymentGateways
{
    public function __construct(private Application $app) {}

    /** @return array<string, OnlinePaymentGateway> */
    public function all(): array
    {
        $gateways = [];
        foreach ((array) config('payments.gateways', []) as $key => $settings) {
            $class = $settings['adapter'] ?? null;
            if (is_string($class) && is_a($class, OnlinePaymentGateway::class, true)) {
                $gateways[$key] = $this->app->make($class);
            }
        }

        return $gateways;
    }

    public function find(string $key): ?OnlinePaymentGateway
    {
        return $this->all()[$key] ?? null;
    }

    /** Test money must never settle a real invoice, so sandbox stays away from the live website. */
    public function isOffered(OnlinePaymentGateway $gateway): bool
    {
        return $gateway->isConfigured() && ($gateway->mode() === 'live' || ! $this->app->environment('production'));
    }

    /**
     * Gateways a customer can use now: none while Payments is switched off in Feature
     * control. Payments already started are still confirmed.
     *
     * @return array<string, OnlinePaymentGateway>
     */
    public function offered(?BigDecimal $amount = null, string $currency = 'BDT'): array
    {
        if (! $this->app->make(FeatureManager::class)->isEnabled('payments')) {
            return [];
        }

        return array_filter($this->all(), fn (OnlinePaymentGateway $gateway): bool => $this->isOffered($gateway) && ($amount === null || $gateway->accepts($amount, $currency)));
    }
}
