<?php

namespace App\Services\Payments;

/**
 * What the provider itself says about one payment.
 */
final readonly class GatewayResult
{
    public const PAID = 'paid';

    public const PENDING = 'pending';

    public const FAILED = 'failed';

    public const CANCELLED = 'cancelled';

    public function __construct(
        public string $status,
        public ?string $reference = null,
        public ?string $transactionId = null,
        public ?string $amount = null,
        public ?string $currency = null,
        public ?string $channel = null,
        public ?string $note = null,
        /** The provider marked a paid transaction as risky: a person must decide. */
        public bool $risky = false,
    ) {}
}
