<?php

namespace Database\Factories;

use App\Models\BillingDocument;
use App\Services\Billing\OfficeDate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds a one-line document with matching totals.
 *
 * @extends Factory<BillingDocument>
 */
class BillingDocumentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'type' => BillingDocument::INVOICE,
            'number' => fake()->unique()->numerify('INV-TEST-######'),
            'status' => BillingDocument::ISSUED,
            'customer_name' => fake()->name(),
            'customer_email' => fake()->unique()->safeEmail(),
            'customer_phone' => '01700000000',
            'locale' => 'en',
            'currency' => 'BDT',
            'subtotal' => '10000.00',
            'total' => '10000.00',
            'issue_date' => OfficeDate::today(),
            'due_date' => OfficeDate::inDays(7),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (BillingDocument $document): void {
            $document->lines()->create(['position' => 1, 'description' => 'Service fee', 'quantity' => '1.00', 'unit_price' => $document->total, 'line_total' => $document->total]);
        });
    }

    public function total(string $total): static
    {
        return $this->state(['subtotal' => $total, 'total' => $total]);
    }

    public function draft(): static
    {
        return $this->state(['status' => BillingDocument::DRAFT, 'number' => null, 'issue_date' => null]);
    }

    public function quotation(): static
    {
        return $this->state([
            'type' => BillingDocument::QUOTATION, 'number' => fake()->unique()->numerify('QT-TEST-######'),
            'status' => BillingDocument::SENT, 'due_date' => null, 'valid_until' => OfficeDate::inDays(7),
        ]);
    }
}
