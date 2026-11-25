<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\MembershipStatus;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Membership;
use App\Models\Package;
use App\Models\TimeSlot;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Creates bookings and monthly memberships.
 *
 * Overbooking protection: every booking locks its time slot row first
 * (SELECT ... FOR UPDATE), so two people booking the same class at the same
 * moment are handled one after the other, and the second one sees the
 * first one's booking when counting free spots.
 */
class BookingService
{
    public function __construct(private ScheduleService $schedule) {}

    /**
     * Book one class (single session, paid at the studio).
     *
     * @param  array{first_name: string, last_name: string, phone: string}  $clientData  phone already normalized
     *
     * @throws BookingException
     */
    public function bookSingle(TimeSlot $slot, CarbonInterface $date, array $clientData, ?CarbonInterface $now = null): Booking
    {
        $now = Carbon::parse($now ?? Carbon::now());
        $date = Carbon::parse($date)->startOfDay();

        return DB::transaction(function () use ($slot, $date, $clientData, $now) {
            $slot = $this->lockSlot($slot);
            $single = Package::where('is_monthly', false)->where('is_active', true)->first();
            $session = $this->schedule->sessionFor($slot, $date);
            $lastBookableDay = $now->copy()->startOfDay()->addDays(config('booking.days_ahead') - 1);

            if (! $single || ! $session || $session->hasStarted($now) || $date->gt($lastBookableDay)) {
                throw BookingException::notAvailable();
            }

            $client = $this->findOrCreateClient($clientData);

            $alreadyBooked = $client->bookings()
                ->confirmed()
                ->where('time_slot_id', $slot->id)
                ->whereDate('date', $date)
                ->exists();

            if ($alreadyBooked) {
                throw BookingException::alreadyBooked();
            }

            if ($client->memberships()->where('time_slot_id', $slot->id)->holdingSpotOn($date)->exists()) {
                throw BookingException::coveredByMembership();
            }

            if ($session->isFull()) {
                throw BookingException::classFull();
            }

            return $client->bookings()->create([
                'time_slot_id' => $slot->id,
                'date' => $date,
                'status' => BookingStatus::Confirmed,
                'price_cents' => $single->price_cents,
            ]);
        });
    }

    /**
     * Reserve a spot in a monthly package (3x or 2x per week) starting today.
     * It stays "pending" until the studio marks it as paid.
     *
     * @param  array{first_name: string, last_name: string, phone: string}  $clientData  phone already normalized
     *
     * @throws BookingException
     */
    public function reserveMonthly(TimeSlot $slot, array $clientData, ?CarbonInterface $today = null): Membership
    {
        $startsOn = Carbon::parse($today ?? Carbon::today())->startOfDay();

        return DB::transaction(function () use ($slot, $clientData, $startsOn) {
            $slot = $this->lockSlot($slot);

            if (! $slot->package->is_monthly) {
                throw BookingException::notAvailable();
            }

            $option = $this->schedule->monthlyOptions($slot->package, $startsOn)
                ->first(fn ($option) => $option->timeSlot->is($slot));

            if (! $option) {
                throw BookingException::notAvailable();
            }

            $client = $this->findOrCreateClient($clientData);

            $alreadyMember = $client->memberships()
                ->where('time_slot_id', $slot->id)
                ->whereIn('status', MembershipStatus::holdingSpot())
                ->whereDate('starts_on', '<=', $option->endsOn)
                ->whereDate('ends_on', '>=', $option->startsOn)
                ->exists();

            if ($alreadyMember) {
                throw BookingException::alreadyMember();
            }

            if ($option->isFull()) {
                throw BookingException::classFull();
            }

            return $client->memberships()->create([
                'time_slot_id' => $slot->id,
                'starts_on' => $option->startsOn,
                'ends_on' => $option->endsOn,
                'status' => MembershipStatus::Pending,
                'price_cents' => $slot->package->price_cents,
            ]);
        });
    }

    private function lockSlot(TimeSlot $slot): TimeSlot
    {
        return TimeSlot::query()->with('package')->lockForUpdate()->findOrFail($slot->id);
    }

    /**
     * The phone identifies the client; the name is updated to what they typed last.
     *
     * @param  array{first_name: string, last_name: string, phone: string}  $data
     */
    private function findOrCreateClient(array $data): Client
    {
        return Client::updateOrCreate(
            ['phone' => $data['phone']],
            ['first_name' => $data['first_name'], 'last_name' => $data['last_name']],
        );
    }
}
