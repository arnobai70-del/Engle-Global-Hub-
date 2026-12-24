<?php

namespace Database\Factories;

use App\Models\TourPackage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Test data only: fictional packages and prices.
 *
 * @extends Factory<TourPackage>
 */
class TourPackageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = 'Test Package '.fake()->unique()->numberBetween(1, 999999);

        return [
            'title' => $title,
            'slug' => Str::slug($title),
            'destination' => 'Test Place',
            'days' => 3,
            'nights' => 2,
            'price_adult' => '10000.00',
            'summary' => 'A test summary.',
            'is_published' => false,
        ];
    }

    public function published(): static
    {
        return $this->state(['is_published' => true]);
    }
}
