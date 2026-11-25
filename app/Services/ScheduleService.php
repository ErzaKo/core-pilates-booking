<?php

namespace App\Services;

use App\Enums\MembershipStatus;
use App\Models\Booking;
use App\Models\Membership;
use App\Models\Package;
use App\Models\TimeSlot;
use App\Support\ClassSession;
use App\Support\MonthlyOption;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Turns the weekly schedule (time slots) into real classes on real dates
 * and works out how many spots are left in each.
 *
 * Free spots in a class = capacity
 *   − monthly members of that time slot whose period covers the date (pending or active)
 *   − confirmed single bookings for that date.
 */
class ScheduleService
{
    /**
     * Every class between two dates (inclusive), sorted by start time.
     *
     * @return Collection<int, ClassSession>
     */
    public function sessionsBetween(CarbonInterface $from, CarbonInterface $to, ?Package $package = null): Collection
    {
        $from = Carbon::parse($from)->startOfDay();
        $to = Carbon::parse($to)->startOfDay();

        $slots = TimeSlot::query()
            ->with(['package', 'instructor'])
            ->where('is_active', true)
            ->whereHas('package', fn ($query) => $query->where('is_active', true))
            ->when($package, fn ($query) => $query->where('package_id', $package->id))
            ->get();

        if ($slots->isEmpty() || $from->gt($to)) {
            return collect();
        }

        $bookingCounts = $this->bookingCounts($slots, $from, $to);
        $memberships = $this->membershipsOverlapping($slots, $from, $to);

        $sessions = collect();

        foreach (CarbonPeriod::create($from, $to) as $day) {
            $date = Carbon::parse($day);

            foreach ($slots as $slot) {
                if (! $slot->package->runsOn($date->isoWeekday())) {
                    continue;
                }

                $members = $memberships->get($slot->id, collect())
                    ->filter(fn (Membership $m) => $m->starts_on->lte($date) && $m->ends_on->gte($date))
                    ->count();

                $singles = $bookingCounts[$slot->id.'|'.$date->toDateString()] ?? 0;

                $sessions->push(new ClassSession($slot, $date, $members + $singles));
            }
        }

        return $sessions->sortBy(fn (ClassSession $s) => $s->startsAt->getTimestamp())->values();
    }

    /**
     * One specific class, or null if that time slot doesn't run on that date
     * (wrong weekday, inactive slot or inactive package).
     */
    public function sessionFor(TimeSlot $slot, CarbonInterface $date): ?ClassSession
    {
        return $this->sessionsBetween($date, $date, $slot->package)
            ->first(fn (ClassSession $s) => $s->timeSlot->is($slot));
    }

    /**
     * Classes a client can book as a single session: from now until the end of
     * the booking window (today + days_ahead − 1), not started yet, not full.
     *
     * @return Collection<int, ClassSession>
     */
    public function bookableSingleSessions(?CarbonInterface $now = null): Collection
    {
        $now = Carbon::parse($now ?? Carbon::now());
        $lastDay = $now->copy()->startOfDay()->addDays(config('booking.days_ahead') - 1);

        return $this->sessionsBetween($now, $lastDay)
            ->reject(fn (ClassSession $s) => $s->hasStarted($now) || $s->isFull())
            ->values();
    }

    /**
     * Times a client can choose for a monthly package starting on the given day.
     * A time only counts as free if a spot is open on every class day of the
     * month, so a new member never lands in a full class.
     *
     * @return Collection<int, MonthlyOption>
     */
    public function monthlyOptions(Package $package, CarbonInterface $startsOn): Collection
    {
        $startsOn = Carbon::parse($startsOn)->startOfDay();
        $endsOn = Membership::periodEndFor($startsOn);

        return $this->sessionsBetween($startsOn, $endsOn, $package)
            ->groupBy(fn (ClassSession $s) => $s->timeSlot->id)
            ->map(fn (Collection $sessions) => new MonthlyOption(
                timeSlot: $sessions->first()->timeSlot,
                startsOn: $startsOn,
                endsOn: $endsOn,
                freeSpots: $sessions->min(fn (ClassSession $s) => $s->freeSpots),
            ))
            ->sortBy(fn (MonthlyOption $o) => $o->timeSlot->starts_at)
            ->values();
    }

    /**
     * Confirmed single bookings per "slotId|Y-m-d".
     *
     * @param  Collection<int, TimeSlot>  $slots
     * @return array<string, int>
     */
    private function bookingCounts(Collection $slots, Carbon $from, Carbon $to): array
    {
        return Booking::query()
            ->confirmed()
            ->whereIn('time_slot_id', $slots->modelKeys())
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('time_slot_id, date, COUNT(*) as total')
            ->groupBy('time_slot_id', 'date')
            ->toBase()
            ->get()
            ->mapWithKeys(fn ($row) => [
                $row->time_slot_id.'|'.Carbon::parse($row->date)->toDateString() => (int) $row->total,
            ])
            ->all();
    }

    /**
     * Pending/active memberships whose period overlaps the range, grouped by time slot.
     *
     * @param  Collection<int, TimeSlot>  $slots
     * @return Collection<int, Collection<int, Membership>>
     */
    private function membershipsOverlapping(Collection $slots, Carbon $from, Carbon $to): Collection
    {
        return Membership::query()
            ->whereIn('status', MembershipStatus::holdingSpot())
            ->whereIn('time_slot_id', $slots->modelKeys())
            ->whereDate('starts_on', '<=', $to)
            ->whereDate('ends_on', '>=', $from)
            ->get(['id', 'time_slot_id', 'starts_on', 'ends_on'])
            ->groupBy('time_slot_id');
    }
}
