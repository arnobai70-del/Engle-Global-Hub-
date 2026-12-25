<?php

namespace App\Services\Billing;

use App\Models\PaymentRefund;
use App\Models\User;
use App\Services\SettingService;
use Brick\Math\BigDecimal;
use Brick\Math\Exception\MathException;

/**
 * Large refunds need a super admin. The limit is one amount in BDT, kept in
 * Settings › Finance. Refunds of the same payment count together, so a large one
 * cannot be split. No exchange rate is stored, so another currency always counts as large.
 */
class RefundLimit
{
    public const GROUP = 'finance';

    public const KEY = 'refund_super_admin_limit';

    public const DEFAULT = '50000';

    public const CURRENCY = 'BDT';

    public function __construct(private SettingService $settings) {}

    /** An unreadable value counts as zero, so every refund then needs a super admin. */
    public function amount(): BigDecimal
    {
        $value = $this->settings->get(self::GROUP, self::KEY, self::DEFAULT);
        try {
            $amount = Money::of(is_scalar($value) ? trim((string) $value) : '0');
        } catch (MathException) {
            return Money::of('0');
        }

        return $amount->isNegative() ? Money::of('0') : $amount;
    }

    public function needsSuperAdmin(PaymentRefund $refund): bool
    {
        if (strtoupper((string) $refund->currency) !== self::CURRENCY) {
            return true;
        }
        $total = PaymentRefund::query()->where('payment_record_id', $refund->payment_record_id)
            ->where('status', '!=', PaymentRefund::REJECTED)->sum(PaymentRefund::raw('ROUND(amount * 100)'));

        return Money::fromMinor($total)->isGreaterThan($this->amount());
    }

    public function mayApprove(PaymentRefund $refund, User $actor): bool
    {
        return $actor->hasRole('super-admin') || ! $this->needsSuperAdmin($refund);
    }
}
