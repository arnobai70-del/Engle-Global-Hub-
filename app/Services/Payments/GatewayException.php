<?php

namespace App\Services\Payments;

use RuntimeException;

/**
 * A provider call that did not give a usable answer. The message is safe to
 * show and log: it never holds a URL, a key or customer data.
 */
class GatewayException extends RuntimeException
{
    /** @param bool $uncertain true when the provider may still have done what was asked (timeout) */
    public function __construct(string $message, public readonly bool $uncertain = false, public readonly ?string $providerCode = null)
    {
        parent::__construct($message);
    }
}
