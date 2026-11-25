<?php

namespace App\Support;

use App\Models\TimeSlot;
use Illuminate\Support\Carbon;

/**
 * One real class on a specific date, e.g. "Mon 1 Dec, 10:00 with Kaltrina".
 * Not stored in the database: built on the fly from the weekly TimeSlot.
 */
final readonly class ClassSession
{
    public Carbon $startsAt;

    public Carbon $endsAt;

    public int $freeSpots;

    public function __construct(
        public TimeSlot $timeSlot,
        public Carbon $date,
        public int $takenSpots,
    ) {
        $this->startsAt = $date->copy()->setTimeFromTimeString($timeSlot->starts_at);
        $this->endsAt = $this->startsAt->copy()->addMinutes($timeSlot->duration_minutes);
        $this->freeSpots = max(0, $timeSlot->capacity - $takenSpots);
    }

    public function isFull(): bool
    {
        return $this->freeSpots === 0;
    }

    public function hasStarted(?Carbon $now = null): bool
    {
        return $this->startsAt->lte($now ?? Carbon::now());
    }
}
