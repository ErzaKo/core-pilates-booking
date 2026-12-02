<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Membership;
use App\Services\ScheduleService;
use App\Support\ClassSession;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Week overview + day view: every class on a date and who is in it.
 */
class DashboardController extends Controller
{
    /** Bookings made within this many hours get a "new" badge. */
    public const NEW_BOOKING_HOURS = 24;

    public function __invoke(Request $request, ScheduleService $schedule): View
    {
        $date = $this->dateFrom($request->query('data'));
        $now = Carbon::now();
        $weekStart = $now->copy()->startOfDay();
        $weekEnd = $weekStart->copy()->addDays(config('booking.days_ahead') - 1);

        $bookings = Booking::query()
            ->whereDate('date', $date)
            ->with(['client', 'createdBy', 'cancelledBy'])
            ->orderBy('created_at')
            ->get();

        $members = Membership::query()
            ->holdingSpotOn($date)
            ->with('client')
            ->orderBy('created_at')
            ->get()
            ->groupBy('time_slot_id');

        return view('admin.dashboard', [
            'date' => $date,
            'sessions' => $schedule->sessionsBetween($date, $date),
            'members' => $members,
            'bookings' => $bookings->where('status', BookingStatus::Confirmed)->groupBy('time_slot_id'),
            'cancelled' => $bookings->where('status', BookingStatus::Cancelled)->groupBy('time_slot_id'),
            'week' => $this->weekDays($schedule->sessionsBetween($weekStart, $weekEnd), $weekStart, $weekEnd),
            'upcomingSingles' => $this->upcomingSingles($weekStart, $weekEnd, $now),
            'newSince' => $now->copy()->subHours(self::NEW_BOOKING_HOURS),
        ]);
    }

    /**
     * One entry per day of the booking window with how full it is.
     *
     * @param  Collection<int, ClassSession>  $sessions
     * @return Collection<int, array{date: Carbon, classes: int, taken: int, capacity: int}>
     */
    private function weekDays(Collection $sessions, Carbon $from, Carbon $to): Collection
    {
        $byDate = $sessions->groupBy(fn (ClassSession $s) => $s->date->toDateString());

        return collect(range(0, $from->diffInDays($to)))->map(function (int $offset) use ($from, $byDate) {
            $day = $from->copy()->addDays($offset);
            $daySessions = $byDate->get($day->toDateString(), collect());

            return [
                'date' => $day,
                'classes' => $daySessions->count(),
                'taken' => $daySessions->sum('takenSpots'),
                'capacity' => $daySessions->sum(fn (ClassSession $s) => $s->timeSlot->capacity),
            ];
        });
    }

    /**
     * Single sessions booked for the coming week that haven't started yet,
     * in class order, so the owners see every booking without opening each day.
     *
     * @return Collection<int, Booking>
     */
    private function upcomingSingles(Carbon $from, Carbon $to, Carbon $now): Collection
    {
        return Booking::query()
            ->confirmed()
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->with(['client', 'createdBy', 'timeSlot.instructor'])
            ->get()
            ->filter(fn (Booking $b) => $b->startsAt()->gt($now))
            ->sortBy(fn (Booking $b) => $b->startsAt()->getTimestamp())
            ->values();
    }

    private function dateFrom(mixed $value): Carbon
    {
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            try {
                return Carbon::createFromFormat('!Y-m-d', $value);
            } catch (\Throwable) {
                // fall through to today
            }
        }

        return Carbon::today();
    }
}
