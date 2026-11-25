<?php

namespace Database\Factories;

use App\Enums\MembershipStatus;
use App\Models\Client;
use App\Models\Membership;
use App\Models\TimeSlot;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Membership>
 */
class MembershipFactory extends Factory
{
    public function definition(): array
    {
        $startsOn = Carbon::today();

        return [
            'client_id' => Client::factory(),
            'time_slot_id' => TimeSlot::factory(),
            'starts_on' => $startsOn,
            'ends_on' => Membership::periodEndFor($startsOn),
            'status' => MembershipStatus::Pending,
            'price_cents' => 10000,
            'paid_at' => null,
        ];
    }

    public function active(): static
    {
        return $this->state([
            'status' => MembershipStatus::Active,
            'paid_at' => now(),
        ]);
    }
}
