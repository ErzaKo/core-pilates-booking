<?php

namespace Database\Factories;

use App\Models\Instructor;
use App\Models\Package;
use App\Models\TimeSlot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TimeSlot>
 */
class TimeSlotFactory extends Factory
{
    public function definition(): array
    {
        return [
            'package_id' => Package::factory(),
            'instructor_id' => Instructor::factory(),
            'starts_at' => '10:00:00',
            'duration_minutes' => 50,
            'capacity' => 8,
            'is_active' => true,
        ];
    }
}
