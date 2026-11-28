<?php

namespace Tests\Feature;

use App\Enums\MembershipStatus;
use App\Models\Booking;
use App\Models\Instructor;
use App\Models\Membership;
use App\Models\Package;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\ScheduleService;
use Database\Seeders\StudioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * "Now" is Monday 30 Nov 2026, 09:00.
 */
class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Package $threeTimes;

    private TimeSlot $mon10;

    private Instructor $kaltrina;

    private Instructor $adriana;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StudioSeeder::class);
        $this->travelTo(Carbon::parse('2026-11-30 09:00'));
        $this->admin = User::factory()->create();
        $this->threeTimes = Package::where('name', '3x në javë')->firstOrFail();
        $this->mon10 = TimeSlot::where('package_id', $this->threeTimes->id)->where('starts_at', '10:00:00')->firstOrFail();
        $this->kaltrina = Instructor::where('name', 'Kaltrina Zejnullahu')->firstOrFail();
        $this->adriana = Instructor::where('name', 'Adriana Salihu')->firstOrFail();
        $this->actingAs($this->admin);
    }

    public function test_guests_cannot_open_or_change_settings(): void
    {
        auth()->logout();

        $this->get(route('admin.settings.index'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.settings.slots.store'))->assertRedirect(route('admin.login'));
        $this->put(route('admin.settings.prices.update', $this->threeTimes), ['price' => 1])->assertRedirect(route('admin.login'));

        $this->assertSame(10000, $this->threeTimes->fresh()->price_cents);
    }

    public function test_the_settings_page_shows_schedule_instructors_and_prices(): void
    {
        $this->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSeeText('Orari i klasave')
            ->assertSeeText('E hënë, e mërkurë, e premte')
            ->assertSeeTextInOrder(['10:00', '15:00', '16:00', '17:00', '21:00'])
            ->assertSeeText('Instruktoret')
            ->assertSee('value="Kaltrina Zejnullahu"', false)
            ->assertSeeText('Çmimet')
            ->assertSee('value="100"', false)
            ->assertSee('value="15"', false);
    }

    // --- Schedule ---------------------------------------------------------

    public function test_a_new_class_time_can_be_added_and_is_bookable(): void
    {
        $this->post(route('admin.settings.slots.store'), [
            'package_id' => $this->threeTimes->id,
            'starts_at' => '19:00',
            'instructor_id' => $this->adriana->id,
            'capacity' => 6,
        ])->assertRedirect(route('admin.settings.index').'#orari')
            ->assertSessionHas('status', 'U shtua klasa e re në 19:00 (3x në javë).');

        $slot = TimeSlot::where('starts_at', '19:00:00')->sole();
        $this->assertSame(6, $slot->capacity);
        $this->assertSame(50, $slot->duration_minutes);

        $session = app(ScheduleService::class)->sessionFor($slot, Carbon::parse('2026-12-02'));
        $this->assertNotNull($session);
        $this->assertSame(6, $session->freeSpots);
    }

    public function test_a_class_time_cannot_be_added_twice_or_outside_hours(): void
    {
        $this->post(route('admin.settings.slots.store'), [
            'package_id' => $this->threeTimes->id, 'starts_at' => '10:00', 'capacity' => 8,
        ])->assertSessionHasErrorsIn('slot', ['starts_at' => 'Kjo pako ka tashmë një klasë në këtë orë.']);

        $this->post(route('admin.settings.slots.store'), [
            'package_id' => $this->threeTimes->id, 'starts_at' => '23:00', 'capacity' => 8,
        ])->assertSessionHasErrorsIn('slot', 'starts_at');

        $this->post(route('admin.settings.slots.store'), [
            'package_id' => Package::where('is_monthly', false)->value('id'), 'starts_at' => '12:00', 'capacity' => 8,
        ])->assertSessionHasErrorsIn('slot', 'package_id');

        $this->assertSame(8, TimeSlot::count());
    }

    public function test_instructor_and_capacity_can_be_changed(): void
    {
        $this->put(route('admin.settings.slots.update', $this->mon10), [
            'instructor_id' => $this->adriana->id,
            'capacity' => 6,
        ])->assertSessionHasNoErrors();

        $this->mon10->refresh();
        $this->assertTrue($this->mon10->instructor->is($this->adriana));
        $this->assertSame(6, $this->mon10->capacity);
    }

    public function test_capacity_cannot_go_below_people_already_booked(): void
    {
        Booking::factory()->count(5)->create(['time_slot_id' => $this->mon10->id, 'date' => '2026-12-04']);
        Membership::factory()->active()->create([
            'time_slot_id' => $this->mon10->id, 'starts_on' => '2026-11-30', 'ends_on' => '2026-12-29',
        ]);

        // Friday 4 Dec has 5 singles + 1 member = 6.
        $this->put(route('admin.settings.slots.update', $this->mon10), ['capacity' => 5])
            ->assertSessionHasErrorsIn('slot-'.$this->mon10->id, [
                'capacity' => 'Një klasë e ardhshme ka tashmë 6 të rezervuara, prandaj vendet nuk mund të jenë më pak se 6.',
            ]);
        $this->assertSame(8, $this->mon10->fresh()->capacity);

        $this->put(route('admin.settings.slots.update', $this->mon10), ['capacity' => 6])->assertSessionHasNoErrors();
        $this->assertSame(6, $this->mon10->fresh()->capacity);
    }

    public function test_past_bookings_do_not_limit_capacity(): void
    {
        Booking::factory()->count(8)->create(['time_slot_id' => $this->mon10->id, 'date' => '2026-11-27']);

        $this->put(route('admin.settings.slots.update', $this->mon10), ['capacity' => 4])->assertSessionHasNoErrors();
    }

    public function test_an_unused_class_can_be_turned_off_and_back_on(): void
    {
        $this->post(route('admin.settings.slots.toggle', $this->mon10))
            ->assertSessionHas('status', 'Klasa e 10:00 u çaktivizua dhe nuk shfaqet më për rezervim.');
        $this->assertFalse($this->mon10->fresh()->is_active);
        $this->assertNull(app(ScheduleService::class)->sessionFor($this->mon10->fresh(), Carbon::parse('2026-12-02')));

        $this->post(route('admin.settings.slots.toggle', $this->mon10));
        $this->assertTrue($this->mon10->fresh()->is_active);
    }

    public function test_a_class_with_upcoming_clients_cannot_be_turned_off(): void
    {
        Booking::factory()->create(['time_slot_id' => $this->mon10->id, 'date' => '2026-12-02']);
        Membership::factory()->create([
            'time_slot_id' => $this->mon10->id, 'starts_on' => '2026-11-30', 'ends_on' => '2026-12-29',
        ]);
        // Past and cancelled ones don't block.
        Booking::factory()->create(['time_slot_id' => $this->mon10->id, 'date' => '2026-11-27']);
        Membership::factory()->create([
            'time_slot_id' => $this->mon10->id, 'status' => MembershipStatus::Cancelled,
        ]);

        $this->post(route('admin.settings.slots.toggle', $this->mon10))
            ->assertSessionHasErrors(['booking' => 'Klasa e 10:00 nuk mund të çaktivizohet: ka 1 rezervime dhe 1 pako mujore të ardhshme. Anuloni ato së pari.']);

        $this->assertTrue($this->mon10->fresh()->is_active);
    }

    // --- Instructors ------------------------------------------------------

    public function test_an_instructor_can_be_added_and_renamed(): void
    {
        $this->post(route('admin.settings.instructors.store'), ['name' => '  Liridona Krasniqi '])
            ->assertSessionHas('status', 'Instruktorja Liridona Krasniqi u shtua.');

        $new = Instructor::where('name', 'Liridona Krasniqi')->sole();

        $this->put(route('admin.settings.instructors.update', $new), ['name' => 'Liridona K.'])->assertSessionHasNoErrors();
        $this->assertSame('Liridona K.', $new->fresh()->name);

        $this->put(route('admin.settings.instructors.update', $new), ['name' => 'Adriana Salihu'])
            ->assertSessionHasErrorsIn('instructor-'.$new->id, ['name' => 'Kjo instruktore ekziston tashmë.']);
    }

    public function test_an_instructor_with_active_classes_cannot_be_turned_off(): void
    {
        $this->post(route('admin.settings.instructors.toggle', $this->kaltrina))
            ->assertSessionHasErrors(['booking' => 'Kaltrina Zejnullahu jep ende 4 klasa aktive. Caktoni një instruktore tjetër për to së pari.']);

        $this->assertTrue($this->kaltrina->fresh()->is_active);
    }

    public function test_a_free_instructor_can_be_turned_off_and_is_no_longer_offered(): void
    {
        $new = Instructor::create(['name' => 'Liridona Krasniqi', 'is_active' => true]);

        $this->post(route('admin.settings.instructors.toggle', $new))->assertSessionHasNoErrors();
        $this->assertFalse($new->fresh()->is_active);

        // Inactive instructors can't be assigned to classes.
        $this->put(route('admin.settings.slots.update', $this->mon10), ['instructor_id' => $new->id, 'capacity' => 8])
            ->assertSessionHasErrorsIn('slot-'.$this->mon10->id, 'instructor_id');
    }

    // --- Prices -----------------------------------------------------------

    public function test_a_price_change_applies_to_new_bookings_only(): void
    {
        $existing = Membership::factory()->create([
            'time_slot_id' => $this->mon10->id, 'price_cents' => 10000,
        ]);

        $this->put(route('admin.settings.prices.update', $this->threeTimes), ['price' => '110'])
            ->assertRedirect(route('admin.settings.index').'#cmimet')
            ->assertSessionHas('status', 'Çmimi i "3x në javë" u bë 110€. Vlen për rezervimet e reja.');

        $this->assertSame(11000, $this->threeTimes->fresh()->price_cents);
        $this->assertSame(10000, $existing->fresh()->price_cents);

        $packages = $this->get(route('home'))->viewData('booking')['packages'];
        $this->assertSame(110, $packages->firstWhere('id', $this->threeTimes->id)['price']);
    }

    public function test_prices_are_validated(): void
    {
        foreach (['', '0', 'abc', '5000'] as $price) {
            $this->put(route('admin.settings.prices.update', $this->threeTimes), ['price' => $price])
                ->assertSessionHasErrorsIn('price-'.$this->threeTimes->id, 'price');
        }

        $this->assertSame(10000, $this->threeTimes->fresh()->price_cents);
    }
}
