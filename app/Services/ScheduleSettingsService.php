<?php

namespace App\Services;

use App\Enums\MembershipStatus;
use App\Models\Booking;
use App\Models\Membership;
use App\Models\TimeSlot;
use App\Support\ClassSession;
use Illuminate\Support\Carbon;

/**
 * Safety checks for changing the schedule, so a settings change never
 * leaves a client with a booking in a class that no longer fits them.
 */
class ScheduleSettingsService
{
    public function __construct(private ScheduleService $schedule) {}

    /**
     * Upcoming single bookings + monthly members still holding a spot.
     *
     * @return array{bookings: int, memberships: int}
     */
    public function upcomingCommitments(TimeSlot $slot, ?Carbon $today = null): array
    {
        $today = ($today ?? Carbon::today())->copy()->startOfDay();

        return [
            'bookings' => Booking::query()->confirmed()
                ->where('time_slot_id', $slot->id)
                ->whereDate('date', '>=', $today)
                ->count(),
            'memberships' => Membership::query()
                ->where('time_slot_id', $slot->id)
                ->whereIn('status', MembershipStatus::holdingSpot())
                ->whereDate('ends_on', '>=', $today)
                ->count(),
        ];
    }

    public function hasUpcomingCommitments(TimeSlot $slot, ?Carbon $today = null): bool
    {
        return array_sum($this->upcomingCommitments($slot, $today)) > 0;
    }

    /**
     * The most people booked in any upcoming class of this slot:
     * capacity may not go below this.
     */
    public function mostBookedUpcoming(TimeSlot $slot, ?Carbon $today = null): int
    {
        $today = ($today ?? Carbon::today())->copy()->startOfDay();

        $lastDay = collect([
            Booking::query()->confirmed()->where('time_slot_id', $slot->id)->max('date'),
            Membership::query()->where('time_slot_id', $slot->id)
                ->whereIn('status', MembershipStatus::holdingSpot())->max('ends_on'),
        ])->filter()->map(fn ($date) => Carbon::parse($date))->max();

        if (! $lastDay || $lastDay->lt($today)) {
            return 0;
        }

        return (int) $this->schedule->sessionsBetween($today, $lastDay, $slot->package)
            ->filter(fn (ClassSession $s) => $s->timeSlot->is($slot))
            ->max(fn (ClassSession $s) => $s->takenSpots);
    }
}
