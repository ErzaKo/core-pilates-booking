<?php

namespace Tests\Feature;

use App\Enums\MembershipStatus;
use App\Models\Booking;
use App\Models\Membership;
use App\Models\Package;
use App\Models\TimeSlot;
use App\Services\ScheduleService;
use App\Support\ClassSession;
use App\Support\MonthlyOption;
use Database\Seeders\StudioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Tests\TestCase;

/**
 * Dates used: Mon 30 Nov 2026 → Sun 6 Dec 2026 is one full week.
 */
class ScheduleServiceTest extends TestCase
{
    use RefreshDatabase;

    private ScheduleService $schedule;

    private Package $threeTimes;

    private Package $twoTimes;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StudioSeeder::class);
        $this->schedule = app(ScheduleService::class);
        $this->threeTimes = Package::where('name', '3x në javë')->firstOrFail();
        $this->twoTimes = Package::where('name', '2x në javë')->firstOrFail();
    }

    public function test_classes_only_happen_on_their_package_days(): void
    {
        $monday = $this->times($this->schedule->sessionsBetween($this->day('2026-11-30'), $this->day('2026-11-30')));
        $tuesday = $this->times($this->schedule->sessionsBetween($this->day('2026-12-01'), $this->day('2026-12-01')));
        $saturday = $this->schedule->sessionsBetween($this->day('2026-12-05'), $this->day('2026-12-05'));

        $this->assertSame(['10:00', '15:00', '16:00', '17:00', '21:00'], $monday);
        $this->assertSame(['14:00', '18:00', '20:00'], $tuesday);
        $this->assertCount(0, $saturday);
    }

    public function test_a_class_has_correct_times_and_full_capacity_when_empty(): void
    {
        $session = $this->sessionAt('2026-11-30', '10:00');

        $this->assertSame('2026-11-30 10:00', $session->startsAt->format('Y-m-d H:i'));
        $this->assertSame('2026-11-30 10:50', $session->endsAt->format('Y-m-d H:i'));
        $this->assertSame('Kaltrina Zejnullahu', $session->timeSlot->instructor->name);
        $this->assertSame(8, $session->freeSpots);
    }

    public function test_free_spots_subtract_monthly_members_and_single_bookings(): void
    {
        $slot = $this->slot($this->threeTimes, '10:00');
        $period = ['time_slot_id' => $slot->id, 'starts_on' => '2026-11-30', 'ends_on' => '2026-12-29'];

        Membership::factory()->count(2)->active()->create($period);
        Membership::factory()->create($period); // pending also holds a spot
        Membership::factory()->create([...$period, 'status' => MembershipStatus::Cancelled]);
        Membership::factory()->create([...$period, 'status' => MembershipStatus::Expired]);
        // Starts later in the week, so it does not count on Monday.
        Membership::factory()->active()->create([...$period, 'starts_on' => '2026-12-02']);

        Booking::factory()->count(2)->create(['time_slot_id' => $slot->id, 'date' => '2026-11-30']);
        Booking::factory()->cancelled()->create(['time_slot_id' => $slot->id, 'date' => '2026-11-30']);
        Booking::factory()->create(['time_slot_id' => $slot->id, 'date' => '2026-12-02']);

        // Monday: 3 members + 2 single bookings = 5 taken.
        $this->assertSame(3, $this->sessionAt('2026-11-30', '10:00')->freeSpots);
        // Wednesday: 4 members + 1 single booking = 5 taken.
        $this->assertSame(3, $this->sessionAt('2026-12-02', '10:00')->freeSpots);
        // Other classes that day are untouched.
        $this->assertSame(8, $this->sessionAt('2026-11-30', '15:00')->freeSpots);
    }

    public function test_bookable_single_sessions_cover_the_next_seven_days(): void
    {
        $sessions = $this->schedule->bookableSingleSessions($this->day('2026-11-30 09:30'));

        // Mon/Wed/Fri × 5 classes + Tue/Thu × 3 classes = 21 in Mon 30 Nov – Sun 6 Dec.
        $this->assertCount(21, $sessions);
        $this->assertSame('2026-11-30 10:00', $sessions->first()->startsAt->format('Y-m-d H:i'));
        $this->assertSame('2026-12-04 21:00', $sessions->last()->startsAt->format('Y-m-d H:i'));
    }

    public function test_bookable_single_sessions_skip_started_and_full_classes(): void
    {
        $tuesday1400 = $this->slot($this->twoTimes, '14:00');
        Booking::factory()->count(8)->create(['time_slot_id' => $tuesday1400->id, 'date' => '2026-12-01']);

        // At 15:30 on Monday, the 10:00 and 15:00 classes have already started.
        $sessions = $this->schedule->bookableSingleSessions($this->day('2026-11-30 15:30'));

        $this->assertCount(21 - 2 - 1, $sessions);
        $this->assertSame('2026-11-30 16:00', $sessions->first()->startsAt->format('Y-m-d H:i'));
        $this->assertFalse($sessions->contains(
            fn (ClassSession $s) => $s->timeSlot->is($tuesday1400) && $s->date->toDateString() === '2026-12-01'
        ));
    }

    public function test_bookable_window_moves_with_today(): void
    {
        // From Thursday, the window reaches next Wednesday and includes next Monday.
        $sessions = $this->schedule->bookableSingleSessions($this->day('2026-12-03 08:00'));

        $this->assertSame('2026-12-09', $sessions->last()->date->toDateString());
        $this->assertTrue($sessions->contains(fn (ClassSession $s) => $s->date->toDateString() === '2026-12-07'));
        $this->assertFalse($sessions->contains(fn (ClassSession $s) => $s->date->toDateString() === '2026-12-10'));
    }

    public function test_monthly_options_use_the_lowest_free_spots_across_the_month(): void
    {
        $tenOClock = $this->slot($this->threeTimes, '10:00');
        $threeOClock = $this->slot($this->threeTimes, '15:00');

        // One Wednesday mid-month is fully booked at 10:00.
        Booking::factory()->count(8)->create(['time_slot_id' => $tenOClock->id, 'date' => '2026-12-16']);
        // One monthly member already holds 15:00 for the whole month.
        Membership::factory()->active()->create([
            'time_slot_id' => $threeOClock->id, 'starts_on' => '2026-11-30', 'ends_on' => '2026-12-29',
        ]);

        $options = $this->schedule->monthlyOptions($this->threeTimes, $this->day('2026-11-30'))
            ->mapWithKeys(fn (MonthlyOption $o) => [$o->timeSlot->startTime() => $o]);

        $this->assertSame(['10:00', '15:00', '16:00', '17:00', '21:00'], $options->keys()->all());
        $this->assertTrue($options['10:00']->isFull());
        $this->assertSame(7, $options['15:00']->freeSpots);
        $this->assertSame(8, $options['16:00']->freeSpots);
        $this->assertSame('2026-12-29', $options['16:00']->endsOn->toDateString());
    }

    public function test_monthly_options_only_include_the_packages_own_times(): void
    {
        $options = $this->schedule->monthlyOptions($this->twoTimes, $this->day('2026-11-30'));

        $this->assertSame(
            ['14:00', '18:00', '20:00'],
            $options->map(fn (MonthlyOption $o) => $o->timeSlot->startTime())->all(),
        );
    }

    public function test_inactive_time_slots_and_packages_are_hidden(): void
    {
        $this->slot($this->threeTimes, '21:00')->update(['is_active' => false]);
        $this->twoTimes->update(['is_active' => false]);

        $sessions = $this->schedule->sessionsBetween($this->day('2026-11-30'), $this->day('2026-12-06'));

        $this->assertCount(3 * 4, $sessions); // only Mon/Wed/Fri, 4 times each
        $this->assertNotContains('21:00', $this->times($sessions));
    }

    private function day(string $value): Carbon
    {
        return Carbon::parse($value);
    }

    private function slot(Package $package, string $time): TimeSlot
    {
        return TimeSlot::where('package_id', $package->id)->where('starts_at', "{$time}:00")->firstOrFail();
    }

    private function sessionAt(string $date, string $time): ClassSession
    {
        return $this->schedule->sessionsBetween($this->day($date), $this->day($date))
            ->firstOrFail(fn (ClassSession $s) => $s->timeSlot->startTime() === $time);
    }

    /**
     * @param  Collection<int, ClassSession>  $sessions
     * @return list<string>
     */
    private function times($sessions): array
    {
        return $sessions->map(fn (ClassSession $s) => $s->timeSlot->startTime())->unique()->values()->all();
    }
}
