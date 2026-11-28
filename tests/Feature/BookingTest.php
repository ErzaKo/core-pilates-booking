<?php

namespace Tests\Feature;

use App\Enums\MembershipStatus;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Membership;
use App\Models\Package;
use App\Models\TimeSlot;
use Database\Seeders\StudioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * "Now" is Monday 30 Nov 2026, 09:00. The 3x group trains Mon/Wed/Fri.
 */
class BookingTest extends TestCase
{
    use RefreshDatabase;

    private TimeSlot $mon10;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StudioSeeder::class);
        $this->travelTo(Carbon::parse('2026-11-30 09:00'));
        $this->mon10 = $this->slot('3x në javë', '10:00');
    }

    // --- Single sessions -------------------------------------------------

    public function test_a_client_can_book_a_single_session(): void
    {
        $response = $this->post(route('bookings.store'), $this->singleData());

        $booking = Booking::sole();
        $response->assertRedirect(route('bookings.show', $booking));

        $this->assertSame('2026-11-30', $booking->date->toDateString());
        $this->assertSame(1500, $booking->price_cents);
        $this->assertSame(32, strlen($booking->token));
        $this->assertSame('+38344123456', $booking->client->phone);
        $this->assertSame('Arta', $booking->client->first_name);
    }

    public function test_the_confirmation_page_shows_the_booking_in_albanian(): void
    {
        $this->post(route('bookings.store'), $this->singleData());

        $this->get(route('bookings.show', Booking::sole()))
            ->assertOk()
            ->assertSee('Arta Krasniqi')
            ->assertSee('E hënë, 30 nëntor 2026')
            ->assertSee('10:00')
            ->assertSee('Kaltrina Zejnullahu')
            ->assertSee('15€, paguhet në studio');
    }

    public function test_confirmation_pages_cannot_be_opened_by_id(): void
    {
        $this->post(route('bookings.store'), $this->singleData());

        $this->get('/rezervimi/'.Booking::sole()->id)->assertNotFound();
    }

    public function test_names_and_phone_are_required_and_validated(): void
    {
        $this->from('/')
            ->post(route('bookings.store'), $this->singleData([
                'first_name' => '',
                'last_name' => 'K4rasniqi',
                'phone' => '12345',
            ]))
            ->assertRedirect('/')
            ->assertSessionHasErrors([
                'first_name' => 'Ju lutem plotësoni emrin.',
                'last_name' => 'mbiemrin duhet të përmbajë vetëm shkronja.',
                'phone' => 'Numri i telefonit nuk është i saktë. Shembull: 044 123 456',
            ]);

        $this->assertSame(0, Booking::count());
    }

    public function test_albanian_letters_in_names_are_accepted_and_spaces_cleaned(): void
    {
        $this->post(route('bookings.store'), $this->singleData([
            'first_name' => '  Ëndrita ',
            'last_name' => 'Çeku-Berisha',
        ]))->assertSessionHasNoErrors();

        $this->assertSame('Ëndrita', Client::sole()->first_name);
        $this->assertSame('Çeku-Berisha', Client::sole()->last_name);
    }

    public function test_a_full_class_cannot_be_booked(): void
    {
        Booking::factory()->count(8)->create(['time_slot_id' => $this->mon10->id, 'date' => '2026-11-30']);

        $this->from('/')
            ->post(route('bookings.store'), $this->singleData())
            ->assertRedirect('/')
            ->assertSessionHasErrors(['booking' => 'Na vjen keq, kjo klasë sapo u mbush. Ju lutem zgjidhni një orar tjetër.']);

        $this->assertSame(8, Booking::count());
    }

    public function test_the_last_free_spot_goes_to_the_first_client_only(): void
    {
        Booking::factory()->count(7)->create(['time_slot_id' => $this->mon10->id, 'date' => '2026-11-30']);

        $this->post(route('bookings.store'), $this->singleData())->assertSessionHasNoErrors();
        $this->post(route('bookings.store'), $this->singleData(['phone' => '049 999 888']))
            ->assertSessionHasErrors('booking');

        $this->assertSame(8, Booking::count());
    }

    public function test_the_same_phone_cannot_book_the_same_class_twice(): void
    {
        $this->post(route('bookings.store'), $this->singleData(['phone' => '044 123 456']));

        // Same number typed differently.
        $this->post(route('bookings.store'), $this->singleData(['phone' => '+383 44 123 456']))
            ->assertSessionHasErrors(['booking' => 'Keni rezervuar tashmë këtë klasë me këtë numër telefoni.']);

        $this->assertSame(1, Booking::count());
        $this->assertSame(1, Client::count());
    }

    public function test_a_returning_client_is_recognized_by_phone(): void
    {
        $this->post(route('bookings.store'), $this->singleData());
        $this->post(route('bookings.store'), $this->singleData([
            'date' => '2026-12-02',
            'first_name' => 'Artë',
            'phone' => '0441 23 456',
        ]));

        $this->assertSame(1, Client::count());
        $this->assertSame(2, Client::sole()->bookings()->count());
        $this->assertSame('Artë', Client::sole()->first_name);
    }

    public function test_classes_that_started_or_are_outside_the_window_cannot_be_booked(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 10:05'));

        $cases = [
            ['date' => '2026-11-30'], // 10:00 class already started
            ['date' => '2026-11-27'], // in the past
            ['date' => '2026-12-07'], // 8th day, outside the 1-week window
            ['date' => '2026-12-01'], // Tuesday: the 10:00 class only runs Mon/Wed/Fri
        ];

        foreach ($cases as $case) {
            $this->post(route('bookings.store'), $this->singleData($case))
                ->assertSessionHasErrors(['booking' => 'Kjo klasë nuk është më e disponueshme për rezervim.']);
        }

        $this->assertSame(0, Booking::count());
    }

    public function test_inactive_classes_cannot_be_booked(): void
    {
        $this->mon10->update(['is_active' => false]);

        $this->post(route('bookings.store'), $this->singleData())->assertSessionHasErrors('booking');
    }

    public function test_a_monthly_member_cannot_also_book_their_own_class_as_single(): void
    {
        $client = Client::factory()->create(['phone' => '+38344123456']);
        Membership::factory()->active()->create([
            'client_id' => $client->id,
            'time_slot_id' => $this->mon10->id,
            'starts_on' => '2026-11-30',
            'ends_on' => '2026-12-29',
        ]);

        $this->post(route('bookings.store'), $this->singleData())
            ->assertSessionHasErrors(['booking' => 'Kjo klasë është tashmë pjesë e pakos suaj mujore.']);
    }

    // --- Monthly packages ------------------------------------------------

    public function test_a_client_can_reserve_a_monthly_package_as_pending(): void
    {
        $slot = $this->slot('2x në javë', '18:00');

        $response = $this->post(route('memberships.store'), $this->clientData(['time_slot_id' => $slot->id]));

        $membership = Membership::sole();
        $response->assertRedirect(route('memberships.show', $membership));

        $this->assertSame(MembershipStatus::Pending, $membership->status);
        $this->assertSame('2026-11-30', $membership->starts_on->toDateString());
        $this->assertSame('2026-12-29', $membership->ends_on->toDateString());
        $this->assertSame(8000, $membership->price_cents);
        $this->assertNull($membership->paid_at);
    }

    public function test_the_monthly_confirmation_page_shows_days_period_and_status(): void
    {
        $this->post(route('memberships.store'), $this->clientData(['time_slot_id' => $this->mon10->id]));

        $this->get(route('memberships.show', Membership::sole()))
            ->assertOk()
            ->assertSee('3x në javë')
            ->assertSee('e hënë, e mërkurë, e premte')
            ->assertSee('30 nëntor – 29 dhjetor 2026')
            ->assertSee('100€ / muaj')
            ->assertSee('Në pritje');
    }

    public function test_a_monthly_spot_cannot_be_reserved_when_any_class_that_month_is_full(): void
    {
        Booking::factory()->count(8)->create(['time_slot_id' => $this->mon10->id, 'date' => '2026-12-16']);

        $this->post(route('memberships.store'), $this->clientData(['time_slot_id' => $this->mon10->id]))
            ->assertSessionHasErrors('booking');

        $this->assertSame(0, Membership::count());
    }

    public function test_the_same_phone_cannot_reserve_the_same_monthly_slot_twice(): void
    {
        $this->post(route('memberships.store'), $this->clientData(['time_slot_id' => $this->mon10->id]));

        $this->post(route('memberships.store'), $this->clientData(['time_slot_id' => $this->mon10->id]))
            ->assertSessionHasErrors(['booking' => 'Jeni regjistruar tashmë në këtë orar mujor me këtë numër telefoni.']);

        $this->assertSame(1, Membership::count());
    }

    public function test_a_monthly_reservation_takes_a_spot_from_single_bookings(): void
    {
        Booking::factory()->count(7)->create(['time_slot_id' => $this->mon10->id, 'date' => '2026-11-30']);

        $this->post(route('memberships.store'), $this->clientData(['time_slot_id' => $this->mon10->id]))
            ->assertSessionHasNoErrors();

        $this->post(route('bookings.store'), $this->singleData(['phone' => '049 999 888']))
            ->assertSessionHasErrors(['booking' => 'Na vjen keq, kjo klasë sapo u mbush. Ju lutem zgjidhni një orar tjetër.']);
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
        return $this->asHumanForm([
            'first_name' => 'Arta',
            'last_name' => 'Krasniqi',
            'phone' => '044 123 456',
            ...$overrides,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function singleData(array $overrides = []): array
    {
        return $this->clientData([
            'time_slot_id' => $this->mon10->id,
            'date' => '2026-11-30',
            ...$overrides,
        ]);
    }
}
