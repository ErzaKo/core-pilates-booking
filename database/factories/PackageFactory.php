<?php

namespace Database\Factories;

use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Package>
 */
class PackageFactory extends Factory
{
    /** Defaults to a monthly Mon/Wed/Fri package. */
    public function definition(): array
    {
        return [
            'name' => '3x në javë',
            'is_monthly' => true,
            'price_cents' => 10000,
            'weekdays' => [1, 3, 5],
            'is_active' => true,
        ];
    }

    public function single(): static
    {
        return $this->state([
            'name' => 'Seancë e vetme',
            'is_monthly' => false,
            'price_cents' => 1500,
            'weekdays' => null,
        ]);
    }
}
