<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminBookingRequest;
use App\Models\Booking;
use App\Models\TimeSlot;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Single sessions managed by the studio.
 */
class BookingController extends Controller
{
    public function store(StoreAdminBookingRequest $request, BookingService $bookings): RedirectResponse
    {
        try {
            $booking = $bookings->bookSingle(
                TimeSlot::findOrFail($request->validated('time_slot_id')),
                Carbon::createFromFormat('!Y-m-d', $request->validated('date')),
                $request->clientData(),
                by: $request->user(),
            );
        } catch (BookingException $e) {
            return back()->withInput()->withErrors(['booking' => $e->getMessage()]);
        }

        return back()->with('status', "U rezervua: {$booking->client->fullName()}.");
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        try {
            $booking->cancel(by: $request->user());
        } catch (BookingException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        }

        $message = "Rezervimi i {$booking->client->fullName()} u anulua.";

        return back()->with('status', $booking->cancelled_late ? "{$message} (anulim i vonë)" : $message);
    }
}
