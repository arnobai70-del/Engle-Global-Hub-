<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Log of one SMS or WhatsApp message: no text and only a masked number. */
class MessageDelivery extends Model
{
    public const QUEUED = 'queued';

    public const SENDING = 'sending';

    public const SENT = 'sent';

    public const FAILED = 'failed';

    public const SKIPPED = 'skipped';

    /** @var array<string, string> */
    public const STATUSES = [
        self::QUEUED => 'Waiting',
        self::SENDING => 'Sending',
        self::SENT => 'Accepted by the provider',
        self::FAILED => 'Failed',
        self::SKIPPED => 'Not sent',
    ];

    public const SMS = 'sms';

    public const WHATSAPP = 'whatsapp';

    /** @var array<string, string> */
    public const CHANNELS = [self::SMS => 'SMS', self::WHATSAPP => 'WhatsApp'];

    /** @var list<string> */
    protected $fillable = ['message_contact_id', 'event', 'channel', 'recipient', 'about', 'dedupe_key', 'status', 'attempts', 'error', 'sent_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['attempts' => 'integer', 'sent_at' => 'datetime'];
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(MessageContact::class, 'message_contact_id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public static function mask(string $e164): string
    {
        return substr($e164, 0, 5).str_repeat('•', max(0, strlen($e164) - 8)).substr($e164, -3);
    }
}
