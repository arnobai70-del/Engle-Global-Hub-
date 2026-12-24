<?php

namespace App\Services\Payments;

/**
 * The provider's answer to a refund request or refund status check.
 */
final readonly class GatewayRefund
{
    public function __construct(
        public ?string $id,
        /** True only when the provider states that the refund is finished. */
        public bool $completed,
        public ?string $amount = null,
        public ?string $note = null,
    ) {}
}
