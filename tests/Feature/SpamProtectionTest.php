<?php

namespace Tests\Feature;

use App\Http\Middleware\ProtectAgainstSpam;
use App\Models\Booking;
use App\Models\Membership;
use App\Models\Package;
use App\Models\TimeSlot;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Database\Seeders\StudioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * "Now" is Monday 30 Nov 2026, 09:00.
 */
class SpamProtectionTest extends TestCase
{
    use RefreshDatabase;

    private const GENERIC_ERROR = 'Diçka shkoi keq. Ju lutem provoni përsëri.';

    private TimeSlot $mon10;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StudioSeeder::class);
        $this->travelTo(Carbon::parse('2026-11-30 09:00'));
        $this->mon10 = TimeSlot::where('package_id', Package::where('name', '3x në javë')->value('id'))
            ->where('starts_at', '10:00:00')
            ->firstOrFail();
    }

    public function test_a_person_filling_in_the_form_can_book(): void
    {
        $this->post(route('bookings.store'), $this->asHumanForm($this->bookingData()))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Booking::count());
    }

    public function test_a_filled_honeypot_is_blocked(): void
    {
        $this->from('/')
            ->post(route('bookings.store'), $this->asHumanForm([...$this->bookingData(), 'website' => 'http://spam.example']))
            ->assertRedirect('/')
            ->assertSessionHasErrors(['booking' => self::GENERIC_ERROR]);

        $this->assertSame(0, Booking::count());
    }

    public function test_a_form_sent_without_the_timestamp_is_blocked(): void
    {
        $this->post(route('bookings.store'), $this->bookingData())
            ->assertSessionHasErrors(['booking' => self::GENERIC_ERROR]);

        $this->post(route('bookings.store'), [...$this->bookingData(), ProtectAgainstSpam::TIMESTAMP => 'forged'])
            ->assertSessionHasErrors(['booking' => self::GENERIC_ERROR]);

        $this->assertSame(0, Booking::count());
    }

    public function test_a_form_sent_too_fast_is_blocked(): void
    {
        $instant = [...$this->bookingData(), ...ProtectAgainstSpam::fields(now()->getTimestamp())];

        $this->post(route('bookings.store'), $instant)
            ->assertSessionHasErrors(['booking' => self::GENERIC_ERROR]);

        $this->assertSame(0, Booking::count());
    }

    public function test_a_form_left_open_too_long_must_be_reloaded(): void
    {
        $stale = [...$this->bookingData(), ...ProtectAgainstSpam::fields(now()->subHours(13)->getTimestamp())];

        $this->post(route('bookings.store'), $stale)
            ->assertSessionHasErrors(['booking' => 'Faqja ka qëndruar e hapur shumë gjatë. Ju lutem rifreskoni faqen dhe provoni përsëri.']);
    }

    public function test_the_monthly_form_is_protected_too(): void
    {
        $this->post(route('memberships.store'), [
            ...$this->bookingData(),
            'website' => 'spam',
        ])->assertSessionHasErrors(['booking' => self::GENERIC_ERROR]);

        $this->assertSame(0, Membership::count());
    }

    public function test_blocked_submissions_keep_what_the_person_typed_except_hidden_fields(): void
    {
        $this->post(route('bookings.store'), [...$this->bookingData(), 'website' => 'x'])
            ->assertSessionHasInput('first_name', 'Arta')
            ->assertSessionMissing('_old_input.website');
    }

    public function test_too_many_bookings_from_one_ip_are_slowed_down(): void
    {
        for ($i = 0; $i < AppServiceProvider::BOOKINGS_PER_MINUTE; $i++) {
            // Invalid phone: rejected by validation, but still counts as an attempt.
            $this->post(route('bookings.store'), $this->asHumanForm($this->bookingData(['phone' => 'x'])))
                ->assertSessionHasErrors('phone');
        }

        $this->post(route('bookings.store'), $this->asHumanForm($this->bookingData(['phone' => '044 100 006'])))
            ->assertSessionHasErrors(['booking' => 'Keni bërë shumë rezervime për pak kohë. Ju lutem provoni përsëri më vonë ose na telefononi.']);

        $this->assertSame(0, Booking::count());

        // A minute later it works again.
        $this->travel(61)->seconds();
        $this->post(route('bookings.store'), $this->asHumanForm($this->bookingData(['phone' => '044 100 006'])))
            ->assertSessionHasNoErrors();
    }

    public function test_the_daily_limit_applies_per_ip(): void
    {
        $limit = AppServiceProvider::BOOKINGS_PER_DAY;

        for ($i = 0; $i < $limit; $i++) {
            if ($i > 0 && $i % 5 === 0) {
                $this->travel(61)->seconds();
            }

            // Invalid phone: rejected by validation, but still counts as an attempt.
            $this->post(route('bookings.store'), $this->asHumanForm($this->bookingData(['phone' => 'x'])));
        }

        $this->travel(61)->seconds();
        $this->post(route('bookings.store'), $this->asHumanForm($this->bookingData()))
            ->assertSessionHasErrors('booking');

        // Another visitor (different IP) is not affected.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
            ->post(route('bookings.store'), $this->asHumanForm($this->bookingData()))
            ->assertSessionHasNoErrors();
    }

    public function test_admin_forms_are_not_rate_limited_by_the_booking_limit(): void
    {
        $admin = User::factory()->create();

        foreach (range(1, 7) as $i) {
            $this->actingAs($admin)
                ->post(route('admin.bookings.store'), $this->bookingData(['phone' => "044 200 00{$i}"]))
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(7, Booking::count());
    }

    public function test_the_blade_component_renders_the_hidden_fields(): void
    {
        $html = Blade::render('<form><x-spam-protection /></form>');

        $this->assertStringContainsString('name="website"', $html);
        $this->assertStringContainsString('tabindex="-1"', $html);
        $this->assertStringContainsString('aria-hidden="true"', $html);
        $this->assertStringContainsString('name="_form_time"', $html);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function bookingData(array $overrides = []): array
    {
        return [
            'time_slot_id' => $this->mon10->id,
            'date' => '2026-11-30',
            'first_name' => 'Arta',
            'last_name' => 'Krasniqi',
            'phone' => '044 123 456',
            ...$overrides,
        ];
    }
}
