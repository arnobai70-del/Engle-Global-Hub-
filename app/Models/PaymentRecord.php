<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A manually recorded offline payment (cash, bank transfer, mobile banking).
 * It records money staff say was received; no gateway is involved and nothing
 * is charged by this system.
 */
class PaymentRecord extends Model
{
    public const STATUS_PENDING = 'pending_verification';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_REJECTED = 'rejected';

    /** @var array<string, string> */
    public const STATUSES = [
        self::STATUS_PENDING => 'Pending verification',
        self::STATUS_VERIFIED => 'Verified',
        self::STATUS_REJECTED => 'Rejected',
    ];

    /** @var array<string, string> */
    public const METHODS = [
        'cash' => 'Cash (office)',
        'bank_transfer' => 'Bank transfer / deposit',
        'bkash' => 'bKash',
        'nagad' => 'Nagad',
        'rocket' => 'Rocket',
        'card_pos' => 'Card (office POS)',
        'cheque' => 'Cheque',
        'other' => 'Other',
    ];

    /**
     * Written only by the online payment system, never chosen in a form.
     *
     * @var array<string, string>
     */
    public const ONLINE_METHODS = [
        'online_sslcommerz' => 'Online (SSLCommerz)',
        'online_bkash' => 'Online (bKash)',
    ];

    /** @var array<string, class-string<Model>> */
    public const PAYABLES = [
        'student_application' => StudentApplication::class,
        'service_enquiry' => ServiceEnquiry::class,
        'flight_enquiry' => FlightEnquiry::class,
        'invoice' => BillingDocument::class,
    ];

    /** @var list<string> */
    protected $fillable = [
        'reference', 'payable_type', 'payable_id', 'amount', 'currency', 'method',
        'paid_on', 'payer_reference', 'purpose', 'receipt_path', 'receipt_mime', 'recorded_by_user_id', 'invoice_id',
    ];

    /** @var list<string> */
    protected $hidden = ['receipt_path'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_on' => 'date', 'verified_at' => 'datetime'];
    }

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    /** The invoice this payment is for. Older payments may have none. */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(BillingDocument::class, 'invoice_id');
    }

    /** @return HasOne<MoneyReceipt, $this> */
    public function moneyReceipt(): HasOne
    {
        return $this->hasOne(MoneyReceipt::class);
    }

    /** @return HasMany<PaymentRefund, $this> */
    public function refunds(): HasMany
    {
        return $this->hasMany(PaymentRefund::class)->latest('id');
    }

    public function methodLabel(): string
    {
        return (self::METHODS + self::ONLINE_METHODS)[$this->method] ?? $this->method;
    }

    public static function onlineMethod(string $gateway): string
    {
        return 'online_'.$gateway;
    }

    /** @return HasOne<OnlinePayment, $this> */
    public function onlinePayment(): HasOne
    {
        return $this->hasOne(OnlinePayment::class);
    }

    /**
     * Staff who cannot see every application only see payments for the
     * applications assigned to them and for invoices they may open.
     *
     * @param  Builder<PaymentRecord>  $query
     */
    public function scopeVisibleToStaff(Builder $query, User $user): void
    {
        if (! $user->canAny(['student-applications.view-all', 'finance.view-all'])) {
            $query->where(function (Builder $query) use ($user): void {
                $query->where(fn (Builder $query) => $query->where('payable_type', (new StudentApplication)->getMorphClass())
                    ->whereIn('payable_id', StudentApplication::query()->where('assigned_consultant_id', $user->getKey())->select('id')));
                if ($user->can('billing.view')) {
                    $query->orWhereIn('invoice_id', BillingDocument::query()->visibleToStaff($user)->select('id'));
                }
            });
        }
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function payableLabel(): string
    {
        $payable = $this->payable;

        return match (true) {
            $payable instanceof StudentApplication => 'Student application '.$payable->reference,
            $payable instanceof ServiceEnquiry => 'Service enquiry '.$payable->reference,
            $payable instanceof BillingDocument => 'Invoice '.$payable->displayNumber(),
            $payable instanceof FlightEnquiry => 'Flight enquiry '.$payable->reference,
            default => 'Unlinked',
        };
    }
}
