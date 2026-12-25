<?php

namespace App\Contracts\Messaging;

/**
 * Sends an SMS. Implementations must never log message bodies. A refused message throws
 * App\Services\Messaging\MessagingException, which says if a second try is safe.
 */
interface SmsSender
{
    public function isConfigured(): bool;

    public function send(string $to, string $message): bool;
}
