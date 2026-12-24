<?php

namespace App\Services\Billing;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Validation\ValidationException;

/**
 * Works out line totals, VAT and the document total. The browser never sends totals.
 */
class BillingCalculator
{
    private const MAX_TOTAL = '9999999999.99';

    /**
     * @param  list<array{description: string, quantity: string, unit_price: string}>  $lines
     * @return array{lines: list<array{position: int, description: string, quantity: string, unit_price: string, line_total: string}>, subtotal: string, discount: string, service_charge: string, vat_rate: string, vat_amount: string, total: string}
     *
     * @throws ValidationException when the discount or total does not make sense
     */
    public function calculate(array $lines, ?string $discount, ?string $serviceCharge, ?string $vatRate): array
    {
        $subtotal = BigDecimal::zero()->toScale(2);
        $rows = [];
        foreach (array_values($lines) as $position => $line) {
            $lineTotal = Money::of($line['quantity'])->multipliedBy(Money::of($line['unit_price']))->toScale(2, RoundingMode::HalfUp);
            $subtotal = $subtotal->plus($lineTotal);
            $rows[] = [
                'position' => $position + 1,
                'description' => $line['description'],
                'quantity' => (string) Money::of($line['quantity']),
                'unit_price' => (string) Money::of($line['unit_price']),
                'line_total' => (string) $lineTotal,
            ];
        }

        $discountAmount = Money::of($discount);
        if ($discountAmount->isGreaterThan($subtotal)) {
            throw ValidationException::withMessages(['discount' => __('The discount cannot be more than the subtotal.')]);
        }

        $charge = Money::of($serviceCharge);
        $rate = Money::of($vatRate);
        $taxable = $subtotal->minus($discountAmount)->plus($charge);
        $vat = $taxable->multipliedBy($rate)->dividedBy(100, 2, RoundingMode::HalfUp);
        $total = $taxable->plus($vat);
        if ($total->isGreaterThan(self::MAX_TOTAL)) {
            throw ValidationException::withMessages(['items' => __('The total is too large.')]);
        }

        return [
            'lines' => $rows,
            'subtotal' => (string) $subtotal,
            'discount' => (string) $discountAmount,
            'service_charge' => (string) $charge,
            'vat_rate' => (string) $rate,
            'vat_amount' => (string) $vat,
            'total' => (string) $total,
        ];
    }
}
