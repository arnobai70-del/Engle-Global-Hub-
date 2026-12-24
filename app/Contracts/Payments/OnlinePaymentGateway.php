<?php

namespace App\Contracts\Payments;

use App\Models\OnlinePayment;
use App\Services\Payments\GatewayException;
use App\Services\Payments\GatewayRefund;
use App\Services\Payments\GatewayResult;
use Brick\Math\BigDecimal;

/**
 * A provider with a hosted payment page. Every method that talks to the provider
 * uses the keys of the payment's own mode (sandbox or live), not today's setting.
 */
interface OnlinePaymentGateway extends PaymentGateway
{
    public function mode(): string;

    public function label(): string;

    /** @return list<string> names of the environment variables that are still empty for the current mode */
    public function missing(): array;

    public function accepts(BigDecimal $amount, string $currency): bool;

    /**
     * Opens a payment session, stores the provider's session number on the
     * payment and returns the https address of the provider's page.
     *
     * @throws GatewayException
     */
    public function start(OnlinePayment $payment, string $returnUrl): string;

    /**
     * Asks the provider, server to server, what happened to a payment.
     *
     * @param  array<string, string>  $hints  untrusted values from the browser or webhook
     *
     * @throws GatewayException
     */
    public function confirm(OnlinePayment $payment, array $hints = []): GatewayResult;

    /**
     * @throws GatewayException
     */
    public function refund(OnlinePayment $payment, BigDecimal $amount, string $refundReference): GatewayRefund;

    /**
     * @throws GatewayException
     */
    public function refundStatus(OnlinePayment $payment, string $providerRefundId): GatewayRefund;
}
