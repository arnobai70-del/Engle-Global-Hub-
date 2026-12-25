<?php

namespace App\Contracts\Messaging;

/**
 * Sends a WhatsApp Business template message. A refused message throws
 * App\Services\Messaging\MessagingException, which says if a second try is safe.
 */
interface WhatsAppSender
{
    public function isConfigured(): bool;

    public function sendTemplate(string $to, string $template, array $parameters = [], string $language = 'bn'): bool;
}
