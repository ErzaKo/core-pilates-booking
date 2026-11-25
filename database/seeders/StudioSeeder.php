<?php

namespace Database\Seeders;

use App\Models\Instructor;
use App\Models\Package;
use App\Models\TimeSlot;
use Illuminate\Database\Seeder;

/**
 * The studio's real setup (confirmed by the client, Nov 2026).
 * Safe to run more than once: it updates existing rows instead of duplicating them.
 */
class StudioSeeder extends Seeder
{
    public function run(): void
    {
        // Both instructors are also the studio owners.
        $tina = Instructor::updateOrCreate(['name' => 'Kaltrina Zejnullahu'], ['is_active' => true]);
        $adriana = Instructor::updateOrCreate(['name' => 'Adriana Salihu'], ['is_active' => true]);

        $threeTimes = Package::updateOrCreate(['name' => '3x në javë'], [
            'is_monthly' => true,
            'price_cents' => 10000,
            'weekdays' => [1, 3, 5], // Mon, Wed, Fri
        ]);

        $twoTimes = Package::updateOrCreate(['name' => '2x në javë'], [
            'is_monthly' => true,
            'price_cents' => 8000,
            'weekdays' => [2, 4], // Tue, Thu
        ]);

        Package::updateOrCreate(['name' => 'Seancë e vetme'], [
            'is_monthly' => false,
            'price_cents' => 1500,
            'weekdays' => null,
        ]);

        $schedule = [
            [$threeTimes, '10:00', $tina],
            [$threeTimes, '15:00', $tina],
            [$threeTimes, '16:00', $adriana],
            [$threeTimes, '17:00', $adriana],
            [$threeTimes, '21:00', $adriana],
            [$twoTimes, '14:00', $adriana],
            [$twoTimes, '18:00', $tina],
            [$twoTimes, '20:00', $tina],
        ];

        foreach ($schedule as [$package, $time, $instructor]) {
            TimeSlot::updateOrCreate(
                ['package_id' => $package->id, 'starts_at' => "{$time}:00"],
                ['instructor_id' => $instructor->id, 'duration_minutes' => 50, 'capacity' => 8],
            );
        }
    }
}
