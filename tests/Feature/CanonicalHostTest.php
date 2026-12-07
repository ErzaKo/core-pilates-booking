<?php

namespace Tests\Feature;

use Database\Seeders\StudioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustHosts;
use Tests\TestCase;

class CanonicalHostTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StudioSeeder::class);
        config([
            'app.url' => 'https://corepilatesks.com',
            'app.redirect_hosts' => ['corepilates.up.railway.app'],
        ]);
    }

    public function test_the_real_domain_is_served_normally(): void
    {
        $this->get('https://corepilatesks.com/')->assertOk()->assertSeeText('Rezervoni vendin');
    }

    public function test_www_and_the_old_railway_link_redirect_to_the_real_domain_keeping_the_path(): void
    {
        $this->get('https://www.corepilatesks.com/admin/login?x=1')
            ->assertStatus(301)
            ->assertRedirect('https://corepilatesks.com/admin/login?x=1');

        $this->get('https://corepilates.up.railway.app/')
            ->assertStatus(301)
            ->assertRedirect('https://corepilatesks.com/');
    }

    public function test_a_form_sent_to_an_old_address_is_redirected_as_a_form(): void
    {
        $this->post('https://corepilates.up.railway.app/admin/login', [])
            ->assertStatus(308)
            ->assertRedirect('https://corepilatesks.com/admin/login');
    }

    public function test_railways_health_check_is_never_redirected(): void
    {
        $this->get('http://healthcheck.railway.app/up')->assertOk();
    }

    public function test_the_nightly_backup_still_works_on_the_old_railway_link(): void
    {
        config(['backup.token' => str_repeat('a', 40)]);

        $this->get('https://corepilates.up.railway.app/backup', ['Authorization' => 'Bearer '.str_repeat('a', 40)])
            ->assertOk()
            ->assertJsonPath('format', 'core-pilates-backup-v1');
    }

    public function test_only_the_sites_own_addresses_are_accepted_in_production(): void
    {
        $patterns = app(TrustHosts::class)->hosts();
        $accepted = fn (string $host) => collect($patterns)->contains(fn ($p) => preg_match('{'.$p.'}i', $host) === 1);

        $this->assertTrue($accepted('corepilatesks.com'));
        $this->assertTrue($accepted('www.corepilatesks.com'));
        $this->assertTrue($accepted('corepilates.up.railway.app'));
        $this->assertTrue($accepted('healthcheck.railway.app'));
        $this->assertFalse($accepted('evil.example.com'));
        $this->assertFalse($accepted('corepilatesks.com.evil.example.com'));
        $this->assertFalse($accepted('other.up.railway.app'));
    }

    public function test_the_old_railway_link_still_works_while_it_is_the_main_address(): void
    {
        config(['app.url' => 'https://corepilates.up.railway.app']);

        $this->get('https://corepilates.up.railway.app/')->assertOk();
    }
}
