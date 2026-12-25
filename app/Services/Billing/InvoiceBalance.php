<?php

namespace App\Services\Billing;

use App\Models\BillingDocument;
use App\Models\PaymentRecord;
use App\Models\PaymentRefund;
use Brick\Math\BigDecimal;

/**
 * What has been paid, refunded and is still due on an invoice. Always worked out
 * from verified payments and paid refunds; there is no stored balance to edit.
 */
final readonly class InvoiceBalance
{
    /** Whole poisha, so SQLite and MariaDB add up exactly the same. */
    private const PAID_SQL = "COALESCE((SELECT SUM(ROUND(p.amount * 100)) FROM payment_records p WHERE p.invoice_id = billing_documents.id AND p.status = 'verified'), 0)";

    private const REFUNDED_SQL = "COALESCE((SELECT SUM(ROUND(r.amount * 100)) FROM payment_refunds r INNER JOIN payment_records rp ON rp.id = r.payment_record_id WHERE rp.invoice_id = billing_documents.id AND r.status = 'paid'), 0)";

    public const COLUMNS_SQL = self::PAID_SQL.' AS paid_minor, '.self::REFUNDED_SQL.' AS refunded_minor';

    public const DUE_SQL = '(ROUND(billing_documents.total * 100) - '.self::PAID_SQL.' + '.self::REFUNDED_SQL.')';

    private function __construct(
        public BigDecimal $total,
        public BigDecimal $paid,
        public BigDecimal $refunded,
        public BigDecimal $due,
        public BigDecimal $overpaid,
    ) {}

    public static function of(BillingDocument $invoice): self
    {
        $paid = $invoice->getAttribute('paid_minor') ?? PaymentRecord::query()->where('invoice_id', $invoice->getKey())
            ->where('status', PaymentRecord::STATUS_VERIFIED)->sum(PaymentRecord::raw('ROUND(amount * 100)'));
        $refunded = $invoice->getAttribute('refunded_minor') ?? PaymentRefund::query()->where('status', PaymentRefund::PAID)
            ->whereHas('payment', fn ($query) => $query->where('invoice_id', $invoice->getKey()))->sum(PaymentRefund::raw('ROUND(amount * 100)'));

        $total = Money::of($invoice->total);
        $paidAmount = Money::fromMinor($paid);
        $refundedAmount = Money::fromMinor($refunded);
        $left = $total->minus($paidAmount)->plus($refundedAmount);
        $zero = Money::of('0');

        return new self(
            $total, $paidAmount, $refundedAmount,
            $invoice->isIssuedInvoice() && $left->isPositive() ? $left : $zero,
            $left->isNegative() ? $left->negated() : $zero,
        );
    }

    /** What may still be recorded: the due amount without payments that wait for verification. */
    public static function open(BillingDocument $invoice): BigDecimal
    {
        $waiting = Money::fromMinor(PaymentRecord::query()->where('invoice_id', $invoice->getKey())
            ->where('status', PaymentRecord::STATUS_PENDING)->sum(PaymentRecord::raw('ROUND(amount * 100)')));

        return self::of($invoice)->due->minus($waiting);
    }

    public function isSettled(): bool
    {
        return ! $this->due->isPositive();
    }

    public function label(): string
    {
        return match (true) {
            $this->isSettled() => 'Paid in full',
            $this->paid->minus($this->refunded)->isPositive() => 'Part paid',
            default => 'Unpaid',
        };
    }
}
