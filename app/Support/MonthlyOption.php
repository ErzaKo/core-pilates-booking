<?php

namespace App\Support;

use App\Models\TimeSlot;
use Illuminate\Support\Carbon;

/**
 * A time a client can choose for a monthly package, e.g. "10:00 with Kaltrina",
 * with the spots that stay free on EVERY class day of the month.
 */
final readonly class MonthlyOption
{
    public function __construct(
        public TimeSlot $timeSlot,
        public Carbon $startsOn,
        public Carbon $endsOn,
        public int $freeSpots,
    ) {}

    public function isFull(): bool
    {
        return $this->freeSpots === 0;
    }
}
