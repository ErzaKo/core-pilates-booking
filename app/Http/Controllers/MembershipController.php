<?php

namespace App\Http\Controllers;

use App\Exceptions\BookingException;
use App\Http\Requests\StoreMembershipRequest;
use App\Models\Membership;
use App\Models\TimeSlot;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Monthly packages (3x or 2x per week), reserved online and paid at the studio.
 */
class MembershipController extends Controller
{
    public function store(StoreMembershipRequest $request, BookingService $bookings): RedirectResponse
    {
        try {
            $membership = $bookings->reserveMonthly(
                TimeSlot::findOrFail($request->validated('time_slot_id')),
                $request->clientData(),
            );
        } catch (BookingException $e) {
            return back()->withInput()->withErrors(['booking' => $e->getMessage()]);
        }

        return redirect()->route('memberships.show', $membership);
    }

    public function show(Membership $membership): View
    {
        $membership->load(['client', 'timeSlot.instructor', 'timeSlot.package']);

        return view('memberships.show', ['membership' => $membership]);
    }
}
