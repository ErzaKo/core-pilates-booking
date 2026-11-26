<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Membership;
use App\Services\ScheduleService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Day view: every class on a date and who is in it.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, ScheduleService $schedule): View
    {
        $date = $this->dateFrom($request->query('data'));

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
        ]);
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
