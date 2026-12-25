<?php

namespace App\Models;

use App\Enums\BusinessService;
use App\Services\Billing\InvoiceBalance;
use App\Services\Billing\OfficeDate;
use App\Services\Consultancy\StudentPortal;
use Database\Factories\BillingDocumentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A quotation or an invoice. Change it only through BillingDesk, which keeps
 * the numbers, totals, statuses and activity log correct.
 */
class BillingDocument extends Model
{
    /** @use HasFactory<BillingDocumentFactory> */
    use HasFactory;

    public const QUOTATION = 'quotation';

    public const INVOICE = 'invoice';

    public const DRAFT = 'draft';

    public const SENT = 'sent';

    public const ACCEPTED = 'accepted';

    public const EXPIRED = 'expired';

    public const ISSUED = 'issued';

    public const CANCELLED = 'cancelled';

    /** @var array<string, string> */
    public const STATUSES = [
        self::DRAFT => 'Draft',
        self::SENT => 'Sent',
        self::ACCEPTED => 'Accepted',
        self::EXPIRED => 'Expired',
        self::ISSUED => 'Issued',
        self::CANCELLED => 'Cancelled',
    ];

    /** @var array<string, list<string>> */
    public const TYPE_STATUSES = [
        self::QUOTATION => [self::DRAFT, self::SENT, self::ACCEPTED, self::EXPIRED, self::CANCELLED],
        self::INVOICE => [self::DRAFT, self::ISSUED, self::CANCELLED],
    ];

    /** @var list<string> */
    protected $fillable = [
        'customer_name', 'customer_email', 'customer_phone', 'customer_address', 'service', 'locale',
        'currency', 'discount', 'service_charge', 'vat_rate', 'valid_until', 'due_date', 'terms',
    ];

    /** @var list<string> */
    protected $hidden = ['pdf_path'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'service' => BusinessService::class,
            'subtotal' => 'decimal:2', 'discount' => 'decimal:2', 'service_charge' => 'decimal:2',
            'vat_rate' => 'decimal:2', 'vat_amount' => 'decimal:2', 'total' => 'decimal:2',
            'issue_date' => 'date', 'valid_until' => 'date', 'due_date' => 'date',
            'sent_at' => 'datetime', 'accepted_at' => 'datetime', 'issued_at' => 'datetime', 'cancelled_at' => 'datetime',
        ];
    }

    /** @return HasMany<BillingDocumentLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(BillingDocumentLine::class)->orderBy('position')->orderBy('id');
    }

    /** The enquiry or application this document is for; none for a walk-in customer. */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_user_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(self::class, 'quotation_id');
    }

    /** @return HasMany<self, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(self::class, 'quotation_id');
    }

    public function replaces(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaces_id');
    }

    /** @return HasMany<self, $this> */
    public function replacements(): HasMany
    {
        return $this->hasMany(self::class, 'replaces_id');
    }

    /** @return HasMany<PaymentRecord, $this> */
    public function invoicePayments(): HasMany
    {
        return $this->hasMany(PaymentRecord::class, 'invoice_id')->latest('paid_on')->latest('id');
    }

    /** Total, paid, refunded and due, worked out from payments and refunds. */
    public function balance(): InvoiceBalance
    {
        return InvoiceBalance::of($this);
    }

    /**
     * Adds the paid and refunded sums, so a list needs one query.
     *
     * @param  Builder<BillingDocument>  $query
     */
    public function scopeWithBalance(Builder $query): void
    {
        $query->select('billing_documents.*')->selectRaw(InvoiceBalance::COLUMNS_SQL);
    }

    /**
     * Issued invoices with money still to pay.
     *
     * @param  Builder<BillingDocument>  $query
     */
    public function scopeWithDue(Builder $query): void
    {
        $query->where('type', self::INVOICE)->where('status', self::ISSUED)->whereRaw(InvoiceBalance::DUE_SQL.' > 0');
    }

    /** Whole days past the due date; zero when it is not late. */
    public function daysLate(): int
    {
        return $this->due_date === null ? 0 : max(0, (int) $this->due_date->diffInDays(OfficeDate::today()));
    }

    public function isQuotation(): bool
    {
        return $this->type === self::QUOTATION;
    }

    public function isInvoice(): bool
    {
        return $this->type === self::INVOICE;
    }

    public function isDraft(): bool
    {
        return $this->status === self::DRAFT;
    }

    public function isIssuedInvoice(): bool
    {
        return $this->isInvoice() && $this->status === self::ISSUED;
    }

    /** True once a sent quotation is past its last valid day, even before the daily job marks it. */
    public function isPastValidity(): bool
    {
        return $this->isQuotation() && $this->status === self::SENT && $this->valid_until !== null && $this->valid_until->toDateString() < OfficeDate::today();
    }

    public function typeLabel(): string
    {
        return $this->isQuotation() ? 'Quotation' : 'Invoice';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->isPastValidity() ? self::EXPIRED : $this->status] ?? $this->status;
    }

    public function displayNumber(): string
    {
        return $this->number ?? '#'.$this->getKey();
    }

    /** @param Builder<BillingDocument> $query */
    public function scopeQuotations(Builder $query): void
    {
        $query->where('type', self::QUOTATION);
    }

    /** @param Builder<BillingDocument> $query */
    public function scopeInvoices(Builder $query): void
    {
        $query->where('type', self::INVOICE);
    }

    /**
     * Staff who cannot see every application see documents they made, documents
     * for applications assigned to them and, with enquiry access, those for service enquiries.
     *
     * @param  Builder<BillingDocument>  $query
     */
    public function scopeVisibleToStaff(Builder $query, User $user): void
    {
        if ($user->canAny(['student-applications.view-all', 'finance.view-all'])) {
            return;
        }

        $query->where(function (Builder $query) use ($user): void {
            $query->where('created_by_user_id', $user->getKey())
                ->orWhere(fn (Builder $query) => $query->where('source_type', (new StudentApplication)->getMorphClass())
                    ->whereIn('source_id', StudentApplication::query()->where('assigned_consultant_id', $user->getKey())->select('id')));
            if ($user->can('service-enquiries.view')) {
                $query->orWhere('source_type', (new ServiceEnquiry)->getMorphClass());
            }
        });
    }

    /**
     * A customer sees documents linked to their login, to their own student
     * profile, or addressed to their verified email. Never drafts.
     *
     * @param  Builder<BillingDocument>  $query
     */
    public function scopeVisibleToCustomer(Builder $query, User $user): void
    {
        $student = app(StudentPortal::class)->studentFor($user);

        $query->where('status', '!=', self::DRAFT)->whereNotNull('number')
            ->where(function (Builder $query) use ($user, $student): void {
                $query->where('customer_user_id', $user->getKey());
                if ($user->hasVerifiedEmail()) {
                    $query->orWhere(fn (Builder $query) => $query->whereNull('customer_user_id')->where('customer_email', strtolower($user->email)));
                }
                if ($student !== null) {
                    $query->orWhere(fn (Builder $query) => $query->whereNull('customer_user_id')->where('source_type', (new StudentApplication)->getMorphClass())
                        ->whereIn('source_id', $student->applications()->select('id')));
                }
            });
    }
}
