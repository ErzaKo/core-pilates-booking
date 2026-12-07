<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Membership;
use App\Models\Package;
use App\Models\TimeSlot;
use Database\Seeders\StudioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * "Now" is Monday 30 Nov 2026, 09:00.
 */
class HomePageTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_the_booking_page_loads_with_logo_and_studio_details(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('images/logo.png')
            ->assertSee('Qetësi në hapësirë, fuqi në çdo lëvizje.')
            ->assertSee('Rezervoni vendin tuaj')
            ->assertSee('Gëzim Sahiti, Ferizaj')
            ->assertSee('@core_pilatesstudioo')
            ->assertSee('+383 48 566 092')
            ->assertSee('href="tel:+38348566092"', false)
            ->assertSee('name="website"', false)
            ->assertSee('name="_form_time"', false);
    }

    public function test_pages_use_the_ring_favicon(): void
    {
        foreach ([route('home'), route('admin.login')] as $url) {
            $this->get($url)
                ->assertSee('<link rel="icon" href="'.asset('favicon.svg').'" type="image/svg+xml">', false)
                ->assertSee('<link rel="apple-touch-icon" href="'.asset('apple-touch-icon.png').'">', false);
        }

        foreach (['favicon.svg', 'favicon.ico', 'favicon-32.png', 'apple-touch-icon.png', 'icon-512.png', 'site.webmanifest'] as $file) {
            $this->assertGreaterThan(0, filesize(public_path($file)), "{$file} is empty");
        }
    }

    public function test_packages_are_listed_single_first_with_prices(): void
    {
        $packages = $this->get(route('home'))->viewData('booking')['packages'];

        $this->assertSame(['Një seancë', '2 herë në javë', '3 herë në javë'], $packages->pluck('title')->all());
        $this->assertSame([15, 80, 100], $packages->pluck('price')->all());
        $this->assertSame(['seancë', 'muaj', 'muaj'], $packages->pluck('unit')->all());
        $this->assertSame('E martë & e enjte', $packages[1]['days']);
        $this->assertSame('E hënë, e mërkurë & e premte', $packages[2]['days']);
        $this->assertSame('≈ 8€ për klasë', $packages[2]['note']);
    }

    public function test_the_next_seven_days_are_offered_with_their_free_classes(): void
    {
        $days = $this->get(route('home'))->viewData('booking')['days'];

        $this->assertCount(7, $days);
        $this->assertSame(['Sot', 'Nesër'], array_column(array_slice($days, 0, 2), 'short'));
        $this->assertSame('E hënë, 30 nëntor', $days[0]['long']);
        $this->assertSame(['10:00', '15:00', '16:00', '17:00', '21:00'], array_column($days[0]['classes'], 'time'));
        $this->assertSame('Kaltrina Zejnullahu', $days[0]['classes'][0]['instructor']);
        $this->assertSame([], $days[5]['classes']); // Saturday
    }

    public function test_full_classes_are_not_shown(): void
    {
        Booking::factory()->count(8)->create(['time_slot_id' => $this->mon10->id, 'date' => '2026-11-30']);
        Booking::factory()->count(5)->create(['time_slot_id' => $this->mon10->id, 'date' => '2026-12-02']);

        $days = $this->get(route('home'))->viewData('booking')['days'];

        $this->assertNotContains('10:00', array_column($days[0]['classes'], 'time'));
        $this->assertSame(3, $days[2]['classes'][0]['free']);
    }

    public function test_monthly_options_hide_full_times_and_show_the_period(): void
    {
        Membership::factory()->count(8)->active()->create([
            'time_slot_id' => $this->mon10->id, 'starts_on' => '2026-11-30', 'ends_on' => '2026-12-29',
        ]);
        $threeTimes = Package::where('name', '3x në javë')->firstOrFail();

        $monthly = $this->get(route('home'))->viewData('booking')['monthly'][$threeTimes->id];

        $this->assertSame('30 nëntor – 29 dhjetor 2026', $monthly['period']);
        $this->assertSame(['15:00', '16:00', '17:00', '21:00'], array_column($monthly['classes'], 'time'));
    }

    public function test_the_choice_is_restored_after_a_failed_submit(): void
    {
        $this->from(route('home'))
            ->post(route('bookings.store'), $this->asHumanForm([
                'package_id' => Package::where('is_monthly', false)->value('id'),
                'time_slot_id' => $this->mon10->id,
                'date' => '2026-11-30',
                'first_name' => 'Arta',
                'last_name' => 'Krasniqi',
                'phone' => 'wrong',
            ]))
            ->assertRedirect(route('home'));

        $response = $this->get(route('home'));
        $old = $response->viewData('booking')['old'];

        $this->assertSame($this->mon10->id, $old['slot']);
        $this->assertSame('2026-11-30', $old['date']);
        $response->assertSee('value="Arta"', false)
            ->assertSee('Numri i telefonit nuk është i saktë');
    }

    public function test_the_page_shows_the_studio_photos(): void
    {
        $response = $this->get(route('home'))->assertOk()->assertSeeText('Hapësira');

        preg_match_all('#/images/studio/([a-z0-9-]+\.webp)#', $response->getContent(), $matches);
        $files = array_unique($matches[1]);

        $this->assertCount(10, $files); // 5 photos × 2 sizes
        foreach ($files as $file) {
            $this->assertFileExists(public_path("images/studio/{$file}"));
        }
    }

    public function test_shared_links_show_a_preview_with_a_studio_photo(): void
    {
        config(['app.url' => 'https://corepilatesks.com']);
        url()->useOrigin('https://corepilatesks.com');

        $this->get('https://corepilatesks.com/')
            ->assertOk()
            ->assertSee('<meta property="og:image" content="https://corepilatesks.com/images/social-preview.jpg">', false)
            ->assertSee('<meta property="og:url" content="https://corepilatesks.com">', false)
            ->assertSee('<meta property="og:title" content="Core Pilates Studio · Rezervo klasën">', false)
            ->assertSee('summary_large_image');

        $this->assertSame([1200, 630], array_slice(getimagesize(public_path('images/social-preview.jpg')), 0, 2));
    }
}
