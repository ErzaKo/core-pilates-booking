<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Kaltrina Zejnullahu',
            'email' => 'kaltrina@example.com',
            'password' => 'secret-password',
        ]);
    }

    public function test_the_login_page_is_shown(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Hyrja për stafin')
            ->assertSee('noindex, nofollow', false);
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_an_admin_can_log_in_and_see_the_dashboard(): void
    {
        $this->post(route('admin.login.store'), [
            'email' => 'kaltrina@example.com',
            'password' => 'secret-password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($this->admin);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Kaltrina Zejnullahu')
            ->assertSee('Orari ditor');
    }

    public function test_after_login_the_admin_returns_to_the_page_they_wanted(): void
    {
        $this->get(route('admin.dashboard'));

        $this->post(route('admin.login.store'), [
            'email' => 'kaltrina@example.com',
            'password' => 'secret-password',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_a_wrong_password_shows_an_error_in_albanian(): void
    {
        $this->from(route('admin.login'))
            ->post(route('admin.login.store'), [
                'email' => 'kaltrina@example.com',
                'password' => 'wrong',
            ])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors(['email' => 'Email-i ose fjalëkalimi është i gabuar.']);

        $this->assertGuest();
    }

    public function test_login_is_blocked_after_five_failed_attempts(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post(route('admin.login.store'), ['email' => 'kaltrina@example.com', 'password' => 'wrong']);
        }

        // Even the correct password is refused while blocked.
        $this->post(route('admin.login.store'), [
            'email' => 'kaltrina@example.com',
            'password' => 'secret-password',
        ])->assertSessionHasErrors(['email' => 'Shumë përpjekje. Provoni përsëri pas 5 minutash.']);

        $this->assertGuest();
    }

    public function test_a_logged_in_admin_is_sent_away_from_the_login_page(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.login'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_an_admin_can_log_out(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }

    public function test_there_is_no_registration_page(): void
    {
        $this->get('/register')->assertNotFound();
        $this->get('/admin/register')->assertNotFound();
    }

    public function test_the_create_admin_command_creates_an_account(): void
    {
        $this->artisan('admin:create', [
            '--name' => 'Adriana Salihu',
            '--email' => 'adriana@example.com',
            '--password' => 'a-strong-password',
        ])->expectsOutput('Admin account created for Adriana Salihu (adriana@example.com).')
            ->assertSuccessful();

        $adriana = User::where('email', 'adriana@example.com')->sole();
        $this->assertSame('Adriana Salihu', $adriana->name);
        $this->assertTrue(Hash::check('a-strong-password', $adriana->password));
    }

    public function test_the_create_admin_command_resets_an_existing_password(): void
    {
        $this->artisan('admin:create', [
            '--email' => 'kaltrina@example.com',
            '--password' => 'a-brand-new-password',
        ])->expectsOutput('Password updated for Kaltrina Zejnullahu (kaltrina@example.com).')
            ->assertSuccessful();

        $this->assertSame(1, User::count());
        $this->assertTrue(Hash::check('a-brand-new-password', $this->admin->fresh()->password));
    }

    public function test_the_create_admin_command_rejects_short_passwords(): void
    {
        $this->artisan('admin:create', [
            '--name' => 'Adriana Salihu',
            '--email' => 'adriana@example.com',
            '--password' => 'short',
        ])->assertFailed();

        $this->assertSame(0, User::where('email', 'adriana@example.com')->count());
    }
}
