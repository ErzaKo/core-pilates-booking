<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\MembershipStatus;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Instructor;
use App\Models\Membership;
use App\Models\Package;
use App\Models\TimeSlot;
use Database\Seeders\StudioSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_studio_seeder_creates_the_real_schedule(): void
    {
        $this->seed(StudioSeeder::class);

        $this->assertSame(
            ['Adriana Salihu', 'Kaltrina Zejnullahu'],
            Instructor::orderBy('name')->pluck('name')->all(),
        );

        $threeTimes = Package::where('name', '3x në javë')->firstOrFail();
        $this->assertTrue($threeTimes->is_monthly);
        $this->assertSame(10000, $threeTimes->price_cents);
        $this->assertSame([1, 3, 5], $threeTimes->weekdays);

        $twoTimes = Package::where('name', '2x në javë')->firstOrFail();
        $this->assertSame(8000, $twoTimes->price_cents);
        $this->assertSame([2, 4], $twoTimes->weekdays);

        $single = Package::where('name', 'Seancë e vetme')->firstOrFail();
        $this->assertFalse($single->is_monthly);
        $this->assertSame(1500, $single->price_cents);
        $this->assertNull($single->weekdays);

        $this->assertSame(
            [
                '10:00' => 'Kaltrina Zejnullahu',
                '15:00' => 'Kaltrina Zejnullahu',
                '16:00' => 'Adriana Salihu',
                '17:00' => 'Adriana Salihu',
                '21:00' => 'Adriana Salihu',
            ],
            $this->scheduleFor($threeTimes),
        );
        $this->assertSame(
            ['14:00' => 'Adriana Salihu', '18:00' => 'Kaltrina Zejnullahu', '20:00' => 'Kaltrina Zejnullahu'],
            $this->scheduleFor($twoTimes),
        );

        $this->assertTrue(TimeSlot::all()->every(fn (TimeSlot $slot) => $slot->capacity === 8 && $slot->duration_minutes === 50));
    }

    public function test_studio_seeder_can_run_twice_without_duplicating(): void
    {
        $this->seed(StudioSeeder::class);
        $this->seed(StudioSeeder::class);

        $this->assertSame(2, Instructor::count());
        $this->assertSame(3, Package::count());
        $this->assertSame(8, TimeSlot::count());
    }

    public function test_client_phone_must_be_unique(): void
    {
        Client::factory()->create(['phone' => '+38344123456']);

        $this->expectException(QueryException::class);

        Client::factory()->create(['phone' => '+38344123456']);
    }

    public function test_package_knows_which_weekdays_it_runs_on(): void
    {
        $package = Package::factory()->create(['weekdays' => [2, 4]]);

        $this->assertTrue($package->runsOn(2));
        $this->assertFalse($package->runsOn(3));
        $this->assertFalse(Package::factory()->single()->create()->runsOn(1));
        $this->assertSame('80€', Package::factory()->make(['price_cents' => 8000])->priceInEuros());
    }

    public function test_membership_period_lasts_one_month_from_join_date(): void
    {
        $this->assertSame('2027-01-09', Membership::periodEndFor(Carbon::parse('2026-12-10'))->toDateString());
        // No overflow into March for end-of-month starts.
        $this->assertSame('2027-02-27', Membership::periodEndFor(Carbon::parse('2027-01-31'))->toDateString());
    }

    public function test_only_pending_and_active_memberships_hold_a_spot_within_their_period(): void
    {
        $slot = TimeSlot::factory()->create();
        $start = Carbon::parse('2026-12-10');
        $period = ['time_slot_id' => $slot->id, 'starts_on' => $start, 'ends_on' => Membership::periodEndFor($start)];

        $pending = Membership::factory()->create($period);
        $active = Membership::factory()->active()->create($period);
        Membership::factory()->create([...$period, 'status' => MembershipStatus::Cancelled]);
        Membership::factory()->create([...$period, 'status' => MembershipStatus::Expired]);

        $holding = fn (string $date) => Membership::holdingSpotOn(Carbon::parse($date))->pluck('id')->sort()->values()->all();

        $this->assertSame([$pending->id, $active->id], $holding('2026-12-10'));
        $this->assertSame([$pending->id, $active->id], $holding('2027-01-09'));
        $this->assertSame([], $holding('2026-12-09'));
        $this->assertSame([], $holding('2027-01-10'));
    }

    public function test_relationships_and_casts(): void
    {
        $booking = Booking::factory()->create();
        $membership = Membership::factory()->create();

        $this->assertInstanceOf(BookingStatus::class, $booking->status);
        $this->assertSame(BookingStatus::Confirmed, $booking->status);
        $this->assertSame(MembershipStatus::Pending, $membership->status);

        $this->assertTrue($booking->client->bookings->contains($booking));
        $this->assertTrue($membership->timeSlot->memberships->contains($membership));
        $this->assertInstanceOf(Package::class, $booking->timeSlot->package);
        $this->assertInstanceOf(Instructor::class, $booking->timeSlot->instructor);
        $this->assertSame(1, Booking::confirmed()->count());
    }

    /**
     * @return array<string, string> start time => instructor name
     */
    private function scheduleFor(Package $package): array
    {
        return $package->timeSlots()->with('instructor')->orderBy('starts_at')->get()
            ->mapWithKeys(fn (TimeSlot $slot) => [$slot->startTime() => $slot->instructor->name])
            ->all();
    }
}
