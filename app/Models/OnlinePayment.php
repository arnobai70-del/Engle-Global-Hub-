<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One attempt to pay an invoice on a provider's page. It becomes money only
 * when OnlinePaymentDesk has confirmed it with the provider and made a payment record.
 */
class OnlinePayment extends Model
{
    public const CREATED = 'created';

    public const PENDING = 'pending';

    public const PAID = 'paid';

    public const FAILED = 'failed';

    public const CANCELLED = 'cancelled';

    public const EXPIRED = 'expired';

    public const REVIEW = 'review';

    /** @var array<string, string> */
    public const STATUSES = [
        self::CREATED => 'Started',
        self::PENDING => 'Waiting for the provider',
        self::PAID => 'Paid',
        self::FAILED => 'Failed',
        self::CANCELLED => 'Cancelled',
        self::EXPIRED => 'Expired',
        self::REVIEW => 'Needs review',
    ];

    /** @var list<string> */
    protected $fillable = ['reference', 'invoice_id', 'user_id', 'gateway', 'mode', 'amount', 'currency', 'status'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'can_accept' => 'boolean', 'checked_at' => 'datetime', 'paid_at' => 'datetime'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(BillingDocument::class, 'invoice_id');
    }

    public function paymentRecord(): BelongsTo
    {
        return $this->belongsTo(PaymentRecord::class);
    }

    /** @param Builder<OnlinePayment> $query */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', [self::CREATED, self::PENDING]);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, [self::CREATED, self::PENDING], true);
    }

    public function isSandbox(): bool
    {
        return $this->mode !== 'live';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
