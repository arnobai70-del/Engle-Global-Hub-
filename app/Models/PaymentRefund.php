<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Money given back for one received payment. Change it only through RefundDesk.
 */
class PaymentRefund extends Model
{
    public const REQUESTED = 'requested';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    /** Sent to an online provider; the answer decides what happens next. */
    public const PROCESSING = 'processing';

    public const PAID = 'paid';

    /** @var array<string, string> */
    public const STATUSES = [
        self::REQUESTED => 'Waiting for approval',
        self::APPROVED => 'Approved, not paid yet',
        self::PROCESSING => 'Sent to the provider',
        self::REJECTED => 'Rejected',
        self::PAID => 'Refund paid',
    ];

    /** @var list<string> */
    protected $fillable = ['reference', 'payment_record_id', 'amount', 'currency', 'reason', 'method', 'status', 'requested_by_user_id'];

    /** @var list<string> */
    protected $hidden = ['proof_path'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'reviewed_at' => 'datetime', 'paid_on' => 'date'];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(PaymentRecord::class, 'payment_record_id');
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by_user_id');
    }

    /** @param Builder<PaymentRefund> $query */
    public function scopeVisibleToStaff(Builder $query, User $user): void
    {
        $query->whereIn('payment_record_id', PaymentRecord::query()->visibleToStaff($user)->select('id'));
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /**
     * Ways to give the money back; the online way only for an online payment.
     *
     * @return array<string, string>
     */
    public function selectableMethods(): array
    {
        return array_intersect_key(PaymentRecord::ONLINE_METHODS, [$this->payment->method => true]) + PaymentRecord::METHODS;
    }

    public function methodLabel(): string
    {
        return (PaymentRecord::METHODS + PaymentRecord::ONLINE_METHODS)[$this->method] ?? $this->method;
    }
}
