<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The numbered receipt for one verified payment. Created only by MoneyReceiptIssuer.
 */
class MoneyReceipt extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'number', 'payment_record_id', 'invoice_number', 'customer_name', 'locale',
        'amount', 'currency', 'issued_on', 'issued_by_user_id',
    ];

    /** @var list<string> */
    protected $hidden = ['pdf_path'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'issued_on' => 'date'];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(PaymentRecord::class, 'payment_record_id');
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by_user_id');
    }
}
