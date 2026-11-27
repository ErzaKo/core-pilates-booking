<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\MembershipStatus;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\Membership;
use App\Models\Package;
use App\Models\TimeSlot;
use App\Services\ScheduleService;
use Database\Seeders\StudioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Booking under test: Monday 30 Nov 2026, 10:00 class → cancel deadline 07:00.
 */
class CancellationTest extends TestCase
{
    use RefreshDatabase;

    private TimeSlot $mon10;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StudioSeeder::class);
        $this->mon10 = TimeSlot::where('package_id', Package::where('name', '3x në javë')->value('id'))
            ->where('starts_at', '10:00:00')
            ->firstOrFail();
    }

    public function test_the_deadline_is_three_hours_before_class(): void
    {
        $booking = $this->booking();

        $this->assertSame('2026-11-30 10:00', $booking->startsAt()->format('Y-m-d H:i'));
        $this->assertSame('2026-11-30 07:00', $booking->cancellationDeadline()->format('Y-m-d H:i'));
    }

    public function test_cancelling_on_time_frees_the_spot(): void
    {
        $booking = $this->booking();
        $schedule = app(ScheduleService::class);

        $this->assertSame(7, $schedule->sessionFor($this->mon10, Carbon::parse('2026-11-30'))->freeSpots);

        $booking->cancel(Carbon::parse('2026-11-30 06:59'));

        $booking->refresh();
        $this->assertSame(BookingStatus::Cancelled, $booking->status);
        $this->assertSame('2026-11-30 06:59', $booking->cancelled_at->format('Y-m-d H:i'));
        $this->assertFalse($booking->cancelled_late);
        $this->assertSame(8, $schedule->sessionFor($this->mon10, Carbon::parse('2026-11-30'))->freeSpots);
    }

    public function test_cancelling_after_the_deadline_is_allowed_but_marked_late(): void
    {
        $booking = $this->booking();

        $booking->cancel(Carbon::parse('2026-11-30 08:30'));

        $this->assertTrue($booking->fresh()->cancelled_late);
    }

    public function test_a_class_that_already_started_cannot_be_cancelled(): void
    {
        $booking = $this->booking();

        $this->expectExceptionObject(BookingException::classAlreadyStarted());

        $booking->cancel(Carbon::parse('2026-11-30 10:00'));
    }

    public function test_a_booking_cannot_be_cancelled_twice(): void
    {
        $booking = $this->booking();
        $booking->cancel(Carbon::parse('2026-11-29 12:00'));

        $this->expectExceptionObject(BookingException::alreadyCancelled());

        $booking->cancel(Carbon::parse('2026-11-29 13:00'));
    }

    public function test_the_same_client_can_book_again_after_cancelling(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 08:00'));
        $data = $this->asHumanForm([
            'time_slot_id' => $this->mon10->id,
            'date' => '2026-11-30',
            'first_name' => 'Arta',
            'last_name' => 'Krasniqi',
            'phone' => '044 123 456',
        ]);

        $this->post(route('bookings.store'), $data);
        Booking::sole()->cancel();

        $this->post(route('bookings.store'), $data)->assertSessionHasNoErrors();
        $this->assertSame(1, Booking::where('status', BookingStatus::Confirmed)->count());
    }

    public function test_cancelling_a_monthly_package_frees_the_spot_for_the_month(): void
    {
        $membership = Membership::factory()->active()->create([
            'time_slot_id' => $this->mon10->id,
            'starts_on' => '2026-11-30',
            'ends_on' => '2026-12-29',
        ]);
        $schedule = app(ScheduleService::class);

        $this->assertSame(7, $schedule->sessionFor($this->mon10, Carbon::parse('2026-12-16'))->freeSpots);

        $membership->cancel(Carbon::parse('2026-12-01 12:00'));

        $this->assertSame(MembershipStatus::Cancelled, $membership->fresh()->status);
        $this->assertSame(8, $schedule->sessionFor($this->mon10, Carbon::parse('2026-12-16'))->freeSpots);

        $this->expectExceptionObject(BookingException::alreadyCancelled());
        $membership->cancel();
    }

    public function test_the_confirmation_page_explains_how_to_cancel(): void
    {
        config(['studio.phone' => '044 111 222']);

        $this->get(route('bookings.show', $this->booking()))
            ->assertSee('3 orë para klasës')
            ->assertSee('e hënë, 30 nëntor në 07:00')
            ->assertSee('044 111 222')
            ->assertSee('href="tel:+38344111222"', false);
    }

    public function test_the_confirmation_page_works_without_a_studio_phone(): void
    {
        config(['studio.phone' => null]);

        $this->get(route('bookings.show', $this->booking()))
            ->assertOk()
            ->assertSee('duke na telefonuar');
    }

    public function test_a_cancelled_booking_shows_as_cancelled(): void
    {
        $booking = $this->booking();
        $booking->cancel(Carbon::parse('2026-11-29 12:00'));

        $this->get(route('bookings.show', $booking))
            ->assertSee('Ky rezervim është anuluar')
            ->assertDontSee('Rezervimi u konfirmua')
            ->assertDontSee('3 orë para klasës');
    }

    public function test_a_cancelled_monthly_package_shows_as_cancelled(): void
    {
        $membership = Membership::factory()->create(['time_slot_id' => $this->mon10->id]);
        $membership->cancel();

        $this->get(route('memberships.show', $membership))
            ->assertSee('Kjo pako mujore është anuluar')
            ->assertSee('Anuluar')
            ->assertDontSee('Vendi juaj konfirmohet');
    }

    private function booking(): Booking
    {
        return Booking::factory()->create(['time_slot_id' => $this->mon10->id, 'date' => '2026-11-30']);
    }
}
