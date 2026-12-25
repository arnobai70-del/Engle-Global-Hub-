<?php

namespace App\Services\Messaging;

use RuntimeException;

/** A message was not accepted. The text is safe to show: no number, no message text, no key. */
class MessagingException extends RuntimeException
{
    public function __construct(string $message, public readonly bool $canRetry = false)
    {
        parent::__construct($message);
    }

    /**
     * After a timeout the provider may already have sent the message, so only a
     * connection that was never made is tried again.
     */
    public static function connection(string $error): self
    {
        $neverConnected = preg_match('/cURL error (6|7)\b/', $error) === 1;

        return new self($neverConnected ? 'The provider could not be reached.' : 'No answer from the provider. The message may have been sent.', $neverConnected);
    }
}
