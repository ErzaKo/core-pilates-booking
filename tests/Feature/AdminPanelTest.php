<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\MembershipStatus;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Membership;
use App\Models\Package;
use App\Models\TimeSlot;
use App\Models\User;
use Database\Seeders\StudioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * "Now" is Monday 30 Nov 2026, 09:00.
 */
class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $adriana;

    private TimeSlot $mon10;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StudioSeeder::class);
        $this->travelTo(Carbon::parse('2026-11-30 09:00'));
        $this->adriana = User::factory()->create(['name' => 'Adriana Salihu']);
        $this->mon10 = $this->slot('3x në javë', '10:00');
    }

    // --- Access ----------------------------------------------------------

    public function test_guests_cannot_use_any_admin_page_or_action(): void
    {
        $booking = Booking::factory()->create(['time_slot_id' => $this->mon10->id, 'date' => '2026-11-30']);
        $membership = Membership::factory()->create(['time_slot_id' => $this->mon10->id]);

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.memberships.index'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.bookings.store'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.bookings.cancel', $booking))->assertRedirect(route('admin.login'));
        $this->post(route('admin.memberships.store'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.memberships.paid', $membership))->assertRedirect(route('admin.login'));
        $this->post(route('admin.memberships.renew', $membership))->assertRedirect(route('admin.login'));
        $this->post(route('admin.memberships.cancel', $membership))->assertRedirect(route('admin.login'));

        $this->assertFalse($booking->fresh()->isCancelled());
        $this->assertSame(MembershipStatus::Pending, $membership->fresh()->status);
    }

    // --- Day view --------------------------------------------------------

    public function test_the_day_view_shows_each_class_and_who_is_in_it(): void
    {
        $member = Client::factory()->create(['first_name' => 'Blerta', 'last_name' => 'Hoxha', 'phone' => '+38344000111']);
        Membership::factory()->active()->create([
            'client_id' => $member->id, 'time_slot_id' => $this->mon10->id,
            'starts_on' => '2026-11-20', 'ends_on' => '2026-12-19',
        ]);
        $single = Client::factory()->create(['first_name' => 'Arta', 'last_name' => 'Krasniqi']);
        Booking::factory()->create(['client_id' => $single->id, 'time_slot_id' => $this->mon10->id, 'date' => '2026-11-30']);

        $this->actingAs($this->adriana)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('E hënë, 30 nëntor 2026')
            ->assertSeeTextInOrder(['10:00', 'Kaltrina Zejnullahu', '2/8 të zëna', '6 të lira'])
            ->assertSeeTextInOrder(['Blerta Hoxha', '+38344000111', 'Mujore', 'Aktive'])
            ->assertSee('href="tel:+38344000111"', false)
            ->assertSeeTextInOrder(['Arta Krasniqi', 'online', 'Seancë', 'Anulo'])
            ->assertSeeTextInOrder(['15:00', '16:00', '17:00', '21:00'])
            // Day summary: 5 classes, 2 booked, 38 free
            ->assertSeeTextInOrder(['Klasa', '5', 'Të rezervuara', '2', 'Vende të lira', '38']);
    }

    public function test_the_admin_can_open_and_share_the_public_booking_page(): void
    {
        $this->actingAs($this->adriana)
            ->get(route('admin.dashboard'))
            ->assertSee('href="'.route('home').'" target="_blank" rel="noopener"', false)
            ->assertSeeText('Faqja e rezervimeve')
            ->assertSeeText('Linku për klientet')
            ->assertSee('value="'.route('home').'"', false);

        // The public page never links to the admin panel.
        $this->get(route('home'))->assertDontSee('/admin');
    }

    public function test_a_cancelled_booking_can_be_deleted(): void
    {
        $booking = Booking::factory()->cancelled()->create(['time_slot_id' => $this->mon10->id, 'date' => '2026-11-30']);

        $this->actingAs($this->adriana)
            ->get(route('admin.dashboard'))
            ->assertSee('Fshi rezervimin e anuluar');

        $this->delete(route('admin.bookings.destroy', $booking))
            ->assertSessionHas('status', "Rezervimi i anuluar i {$booking->client->fullName()} u fshi.");

        $this->assertModelMissing($booking);
        // The client record stays, so their other bookings and history are kept.
        $this->assertModelExists($booking->client);
    }

    public function test_an_active_booking_cannot_be_deleted(): void
    {
        $booking = Booking::factory()->create(['time_slot_id' => $this->mon10->id, 'date' => '2026-11-30']);

        $this->actingAs($this->adriana)
            ->delete(route('admin.bookings.destroy', $booking))
            ->assertSessionHasErrors(['booking' => 'Vetëm rezervimet e anuluara mund të fshihen. Anulojeni së pari.']);

        $this->assertModelExists($booking);
    }

    public function test_only_cancelled_monthly_packages_can_be_deleted(): void
    {
        $cancelled = Membership::factory()->create([
            'time_slot_id' => $this->mon10->id, 'status' => MembershipStatus::Cancelled,
            'starts_on' => '2026-11-30', 'ends_on' => '2026-12-29', 'cancelled_at' => now(), 'cancelled_by' => $this->adriana->id,
        ]);
        $active = Membership::factory()->active()->create(['time_slot_id' => $this->mon10->id]);

        $this->actingAs($this->adriana)
            ->get(route('admin.memberships.index', ['filter' => 'cancelled']))
            ->assertSeeText('Anuluar 30.11.2026, nga Adriana Salihu')
            ->assertSeeText('Fshi');

        $this->delete(route('admin.memberships.destroy', $active))
            ->assertSessionHasErrors(['booking' => 'Vetëm pakot e anuluara mund të fshihen. Anulojeni së pari.']);
        $this->assertModelExists($active);

        $this->delete(route('admin.memberships.destroy', $cancelled))
            ->assertSessionHas('status', "Pako e anuluar e {$cancelled->client->fullName()} u fshi.");
        $this->assertModelMissing($cancelled);
    }

    public function test_guests_cannot_delete(): void
    {
        $booking = Booking::factory()->cancelled()->create(['time_slot_id' => $this->mon10->id]);

        $this->delete(route('admin.bookings.destroy', $booking))->assertRedirect(route('admin.login'));
        $this->assertModelExists($booking);
    }

    public function test_the_week_strip_shows_how_full_each_day_is(): void
    {
        Booking::factory()->count(3)->create(['time_slot_id' => $this->mon10->id, 'date' => '2026-12-02']);

        $week = $this->actingAs($this->adriana)
            ->get(route('admin.dashboard'))
            ->assertSeeText('Java në vazhdim')
            ->viewData('week');

        $this->assertCount(7, $week);
        $this->assertSame('2026-11-30', $week[0]['date']->toDateString());
        $this->assertSame('2026-12-06', $week[6]['date']->toDateString());

        // Wednesday 2 Dec: 5 classes × 8 spots, 3 taken.
        $this->assertSame(['classes' => 5, 'taken' => 3, 'capacity' => 40], array_intersect_key($week[2], array_flip(['classes', 'taken', 'capacity'])));
        // Saturday has no classes.
        $this->assertSame(0, $week[5]['classes']);
    }

    public function test_every_single_booking_of_the_week_is_listed_in_order(): void
    {
        $client = fn (string $name) => Client::factory()->create(['first_name' => $name, 'last_name' => 'Test']);
        $tue14 = $this->slot('2x në javë', '14:00');

        // Created two days ago, so not "new".
        $this->travelTo(Carbon::parse('2026-11-28 12:00'));
        Booking::factory()->create(['client_id' => $client('Earlier')->id, 'time_slot_id' => $tue14->id, 'date' => '2026-12-01']);
        $this->travelTo(Carbon::parse('2026-11-30 09:00'));

        Booking::factory()->create(['client_id' => $client('Friday')->id, 'time_slot_id' => $this->mon10->id, 'date' => '2026-12-04']);
        Booking::factory()->create(['client_id' => $client('Today')->id, 'time_slot_id' => $this->mon10->id, 'date' => '2026-11-30']);
        // Not listed: cancelled, already started (yesterday), outside the 7-day window.
        Booking::factory()->cancelled()->create(['client_id' => $client('Cancelled')->id, 'time_slot_id' => $this->mon10->id, 'date' => '2026-12-02']);
        Booking::factory()->create(['client_id' => $client('Past')->id, 'time_slot_id' => $this->mon10->id, 'date' => '2026-11-27']);
        Booking::factory()->create(['client_id' => $client('Later')->id, 'time_slot_id' => $this->mon10->id, 'date' => '2026-12-07']);

        $response = $this->actingAs($this->adriana)->get(route('admin.dashboard'));

        $this->assertSame(
            ['Today', 'Earlier', 'Friday'],
            $response->viewData('upcomingSingles')->map(fn ($b) => $b->client->first_name)->all(),
        );

        $response->assertSeeText('Seancat e rezervuara këtë javë')
            ->assertSeeTextInOrder(['E hënë, 30 nëntor', 'Today Test', 'E martë, 1 dhjetor', 'Earlier Test', 'E premte, 4 dhjetor', 'Friday Test'])
            ->assertSeeText('2 të reja');
    }

    public function test_the_week_overview_is_shown_even_when_viewing_another_day(): void
    {
        Booking::factory()->create(['time_slot_id' => $this->mon10->id, 'date' => '2026-12-04']);

        $response = $this->actingAs($this->adriana)->get(route('admin.dashboard', ['data' => '2026-12-20']));

        $this->assertCount(1, $response->viewData('upcomingSingles'));
        // 20 Dec is outside the week strip, so no day in it is highlighted.
        $response->assertDontSee('aria-current="date"', false);
    }

    public function test_the_day_view_can_show_another_date(): void
    {
        $this->actingAs($this->adriana);

        $this->get(route('admin.dashboard', ['data' => '2026-12-01']))
            ->assertSee('E martë, 1 dhjetor 2026')
            ->assertSeeTextInOrder(['14:00', 'Adriana Salihu', '18:00', '20:00'])
            ->assertDontSeeText('10:00');

        $this->get(route('admin.dashboard', ['data' => '2026-12-05']))
            ->assertSee('Nuk ka klasa në këtë ditë.');

        $this->get(route('admin.dashboard', ['data' => 'not-a-date']))
            ->assertSee('E hënë, 30 nëntor 2026');
    }

    public function test_the_day_view_lists_cancellations_and_marks_late_ones(): void
    {
        $client = Client::factory()->create(['first_name' => 'Dea', 'last_name' => 'Gashi']);
        Booking::factory()->create([
            'client_id' => $client->id, 'time_slot_id' => $this->mon10->id, 'date' => '2026-11-30',
            'status' => BookingStatus::Cancelled, 'cancelled_at' => '2026-11-30 08:30', 'cancelled_late' => true,
            'cancelled_by' => $this->adriana->id,
        ]);

        $this->actingAs($this->adriana)
            ->get(route('admin.dashboard'))
            ->assertSee('Të anuluara (1)')
            ->assertSee('Dea Gashi')
            ->assertSee('vonë')
            ->assertSee('nga Adriana Salihu')
            ->assertSee('8 të lira');
    }

    // --- Single sessions -------------------------------------------------

    public function test_the_studio_can_add_a_booking_for_someone_who_called(): void
    {
        $this->actingAs($this->adriana)
            ->from(route('admin.dashboard'))
            ->post(route('admin.bookings.store'), $this->clientData([
                'time_slot_id' => $this->mon10->id,
                'date' => '2026-11-30',
            ]))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('status', 'U rezervua: Arta Krasniqi.');

        $booking = Booking::sole();
        $this->assertTrue($booking->createdBy->is($this->adriana));

        $this->get(route('admin.dashboard'))->assertSeeText('shtuar nga Adriana Salihu');
    }

    public function test_the_studio_can_book_beyond_the_one_week_window(): void
    {
        $this->actingAs($this->adriana)
            ->post(route('admin.bookings.store'), $this->clientData([
                'time_slot_id' => $this->mon10->id,
                'date' => '2026-12-14',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('2026-12-14', Booking::sole()->date->toDateString());
    }

    public function test_the_studio_still_cannot_overbook_or_book_started_classes(): void
    {
        $this->actingAs($this->adriana);

        Booking::factory()->count(8)->create(['time_slot_id' => $this->mon10->id, 'date' => '2026-12-02']);
        $this->post(route('admin.bookings.store'), $this->clientData(['time_slot_id' => $this->mon10->id, 'date' => '2026-12-02']))
            ->assertSessionHasErrors('booking');

        $this->travelTo(Carbon::parse('2026-11-30 10:10'));
        $this->post(route('admin.bookings.store'), $this->clientData(['time_slot_id' => $this->mon10->id, 'date' => '2026-11-30']))
            ->assertSessionHasErrors('booking');

        $this->assertSame(8, Booking::count());
    }

    public function test_admin_booking_form_validates_client_details(): void
    {
        $this->actingAs($this->adriana)
            ->post(route('admin.bookings.store'), [
                'time_slot_id' => $this->mon10->id,
                'date' => '2026-11-30',
                'first_name' => '',
                'last_name' => 'Krasniqi',
                'phone' => 'abc',
            ])
            ->assertSessionHasErrors(['first_name', 'phone']);
    }

    public function test_the_studio_can_cancel_a_booking_and_who_did_it_is_saved(): void
    {
        $booking = Booking::factory()->create(['time_slot_id' => $this->mon10->id, 'date' => '2026-11-30']);

        // 09:00 for a 10:00 class: after the 07:00 deadline, so it's late.
        $this->actingAs($this->adriana)
            ->post(route('admin.bookings.cancel', $booking))
            ->assertSessionHas('status', "Rezervimi i {$booking->client->fullName()} u anulua. (anulim i vonë)");

        $booking->refresh();
        $this->assertTrue($booking->isCancelled());
        $this->assertTrue($booking->cancelled_late);
        $this->assertTrue($booking->cancelledBy->is($this->adriana));

        $this->post(route('admin.bookings.cancel', $booking))
            ->assertSessionHasErrors(['booking' => 'Ky rezervim është anuluar tashmë.']);
    }

    // --- Monthly packages ------------------------------------------------

    public function test_the_studio_can_add_a_paid_monthly_package_with_a_start_date(): void
    {
        $this->actingAs($this->adriana)
            ->post(route('admin.memberships.store'), $this->clientData([
                'time_slot_id' => $this->mon10->id,
                'starts_on' => '2026-12-02',
                'paid' => '1',
            ]))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Pako mujore u shtua për Arta Krasniqi.');

        $membership = Membership::sole();
        $this->assertSame(MembershipStatus::Active, $membership->status);
        $this->assertSame('2026-12-02', $membership->starts_on->toDateString());
        $this->assertSame('2027-01-01', $membership->ends_on->toDateString());
        $this->assertTrue($membership->paidBy->is($this->adriana));
        $this->assertTrue($membership->createdBy->is($this->adriana));
    }

    public function test_a_monthly_package_added_without_paying_stays_pending(): void
    {
        $this->actingAs($this->adriana)
            ->post(route('admin.memberships.store'), $this->clientData([
                'time_slot_id' => $this->mon10->id,
                'starts_on' => '2026-11-30',
            ]));

        $membership = Membership::sole();
        $this->assertSame(MembershipStatus::Pending, $membership->status);
        $this->assertNull($membership->paid_by);
    }

    public function test_the_studio_can_mark_a_package_as_paid(): void
    {
        $membership = Membership::factory()->create(['time_slot_id' => $this->mon10->id]);

        $this->actingAs($this->adriana)
            ->post(route('admin.memberships.paid', $membership))
            ->assertSessionHas('status', "Pagesa e {$membership->client->fullName()} u konfirmua.");

        $membership->refresh();
        $this->assertSame(MembershipStatus::Active, $membership->status);
        $this->assertSame('2026-11-30 09:00', $membership->paid_at->format('Y-m-d H:i'));
        $this->assertTrue($membership->paidBy->is($this->adriana));

        $this->post(route('admin.memberships.paid', $membership))
            ->assertSessionHasErrors(['booking' => 'Kjo pako nuk është në pritje të pagesës.']);
    }

    public function test_renewing_starts_the_day_after_the_package_ends(): void
    {
        $membership = Membership::factory()->active()->create([
            'time_slot_id' => $this->mon10->id, 'starts_on' => '2026-11-10', 'ends_on' => '2026-12-09',
        ]);

        $this->actingAs($this->adriana)
            ->post(route('admin.memberships.renew', $membership), ['paid' => '1'])
            ->assertSessionHas('status', "Pako e {$membership->client->fullName()} u vazhdua: 10 dhj – 9 jan 2027.");

        $next = Membership::whereKeyNot($membership->id)->sole();
        $this->assertTrue($next->client->is($membership->client));
        $this->assertTrue($next->timeSlot->is($this->mon10));
        $this->assertSame('2026-12-10', $next->starts_on->toDateString());
        $this->assertSame('2027-01-09', $next->ends_on->toDateString());
        $this->assertSame(MembershipStatus::Active, $next->status);
        $this->assertSame(10000, $next->price_cents);

        // Renewing the same package twice would double-book the client.
        $this->post(route('admin.memberships.renew', $membership))
            ->assertSessionHasErrors(['booking' => 'Jeni regjistruar tashmë në këtë orar mujor me këtë numër telefoni.']);
    }

    public function test_renewing_fails_when_the_class_is_full_next_month(): void
    {
        $membership = Membership::factory()->active()->create([
            'time_slot_id' => $this->mon10->id, 'starts_on' => '2026-11-10', 'ends_on' => '2026-12-09',
        ]);
        Booking::factory()->count(8)->create(['time_slot_id' => $this->mon10->id, 'date' => '2026-12-21']);

        $this->actingAs($this->adriana)
            ->post(route('admin.memberships.renew', $membership))
            ->assertSessionHasErrors('booking');

        $this->assertSame(1, Membership::count());
    }

    public function test_cancelled_packages_cannot_be_renewed(): void
    {
        $membership = Membership::factory()->create([
            'time_slot_id' => $this->mon10->id, 'status' => MembershipStatus::Cancelled,
        ]);

        $this->actingAs($this->adriana)
            ->post(route('admin.memberships.renew', $membership))
            ->assertSessionHasErrors(['booking' => 'Vetëm pakot aktive ose në pritje mund të vazhdohen.']);
    }

    public function test_the_studio_can_cancel_a_monthly_package(): void
    {
        $membership = Membership::factory()->active()->create(['time_slot_id' => $this->mon10->id]);

        $this->actingAs($this->adriana)->post(route('admin.memberships.cancel', $membership));

        $membership->refresh();
        $this->assertSame(MembershipStatus::Cancelled, $membership->status);
        $this->assertTrue($membership->cancelledBy->is($this->adriana));
    }

    public function test_membership_filters_show_the_right_packages(): void
    {
        $make = fn (string $name, array $attributes) => Membership::factory()->create([
            'client_id' => Client::factory()->create(['first_name' => $name, 'last_name' => 'Test']),
            'time_slot_id' => $this->mon10->id,
            ...$attributes,
        ]);

        $make('Pending', ['starts_on' => '2026-11-30', 'ends_on' => '2026-12-29']);
        $make('Active', ['status' => MembershipStatus::Active, 'starts_on' => '2026-11-20', 'ends_on' => '2026-12-19']);
        $make('Ending', ['status' => MembershipStatus::Active, 'starts_on' => '2026-11-04', 'ends_on' => '2026-12-03']);
        $make('Ended', ['status' => MembershipStatus::Active, 'starts_on' => '2026-10-25', 'ends_on' => '2026-11-24']);
        $renewedOld = $make('Renewed', ['status' => MembershipStatus::Active, 'starts_on' => '2026-10-20', 'ends_on' => '2026-11-19']);
        Membership::factory()->active()->create([
            'client_id' => $renewedOld->client_id, 'time_slot_id' => $this->mon10->id,
            'starts_on' => '2026-11-20', 'ends_on' => '2026-12-19',
        ]);
        $make('Cancelled', ['status' => MembershipStatus::Cancelled, 'starts_on' => '2026-11-30', 'ends_on' => '2026-12-29']);

        $names = fn (string $filter) => $this->actingAs($this->adriana)
            ->get(route('admin.memberships.index', ['filter' => $filter]))
            ->assertOk()
            ->viewData('memberships')
            ->map(fn (Membership $m) => $m->client->first_name)
            ->sort()->values()->all();

        $this->assertSame(['Pending'], $names('pending'));
        $this->assertSame(['Active', 'Ending', 'Renewed'], $names('active'));
        $this->assertSame(['Ending'], $names('ending'));
        $this->assertSame(['Ended'], $names('ended'));
        $this->assertSame(['Cancelled'], $names('cancelled'));
    }

    public function test_the_membership_page_shows_details_and_the_add_form(): void
    {
        $membership = Membership::factory()->create([
            'client_id' => Client::factory()->create(['first_name' => 'Arta', 'last_name' => 'Krasniqi']),
            'time_slot_id' => $this->mon10->id,
            'starts_on' => '2026-11-30',
            'ends_on' => '2026-12-29',
        ]);

        $this->actingAs($this->adriana)
            ->get(route('admin.memberships.index'))
            ->assertOk()
            ->assertSee('Arta Krasniqi')
            ->assertSee('3x në javë · 10:00')
            ->assertSee('30.11 – 29.12.2026')
            ->assertSee('Në pritje')
            ->assertSee('Shëno si e paguar')
            ->assertSee('Shto pako mujore')
            ->assertSee('2x në javë · 18:00 · Kaltrina Zejnullahu');
    }

    public function test_the_menu_shows_how_many_packages_wait_for_payment(): void
    {
        Membership::factory()->count(2)->create([
            'time_slot_id' => $this->mon10->id, 'starts_on' => '2026-11-30', 'ends_on' => '2026-12-29',
        ]);
        Membership::factory()->active()->create(['time_slot_id' => $this->mon10->id]);

        $this->actingAs($this->adriana)
            ->get(route('admin.dashboard'))
            ->assertSee('title="2 në pritje të pagesës"', false);

        $this->get(route('admin.memberships.index'))
            ->assertViewHas('counts', fn ($counts) => $counts['pending'] === 2 && $counts['active'] === 1);
    }

    public function test_an_ended_package_shows_as_expired(): void
    {
        $membership = Membership::factory()->active()->create([
            'time_slot_id' => $this->mon10->id, 'starts_on' => '2026-10-25', 'ends_on' => '2026-11-24',
        ]);

        $this->assertSame(MembershipStatus::Expired, $membership->displayStatus());
        $this->assertTrue($membership->hasEnded());
    }

    // --- Helpers ---------------------------------------------------------

    private function slot(string $package, string $time): TimeSlot
    {
        return TimeSlot::where('package_id', Package::where('name', $package)->value('id'))
            ->where('starts_at', "{$time}:00")
            ->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function clientData(array $overrides = []): array
    {
        return ['first_name' => 'Arta', 'last_name' => 'Krasniqi', 'phone' => '044 123 456', ...$overrides];
    }
}
