<?php

namespace App\Http\Controllers;

use App\Exceptions\BookingException;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\TimeSlot;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Single sessions (15€), booked without an account.
 */
class BookingController extends Controller
{
    public function store(StoreBookingRequest $request, BookingService $bookings): RedirectResponse
    {
        try {
            $booking = $bookings->bookSingle(
                TimeSlot::findOrFail($request->validated('time_slot_id')),
                Carbon::createFromFormat('Y-m-d', $request->validated('date')),
                $request->clientData(),
            );
        } catch (BookingException $e) {
            return back()->withInput()->withErrors(['booking' => $e->getMessage()]);
        }

        return redirect()->route('bookings.show', $booking);
    }

    public function show(Booking $booking): View
    {
        $booking->load(['client', 'timeSlot.instructor']);

        return view('bookings.show', ['booking' => $booking]);
    }
}
