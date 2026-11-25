<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName('female'),
            'last_name' => fake()->lastName(),
            // Kosovo mobile format: +383 4X XXX XXX
            'phone' => '+3834'.fake()->unique()->numerify('#######'),
        ];
    }
}
