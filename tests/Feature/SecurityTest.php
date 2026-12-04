<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_send_a_content_security_policy_and_permissions_policy(): void
    {
        foreach ([route('home'), route('admin.login')] as $url) {
            $response = $this->get($url);

            $csp = $response->headers->get('Content-Security-Policy');
            $this->assertStringContainsString("default-src 'self'", $csp);
            $this->assertStringContainsString('https://fonts.bunny.net', $csp);
            $this->assertStringContainsString("frame-ancestors 'self'", $csp);
            $this->assertStringContainsString("object-src 'none'", $csp);

            $this->assertStringContainsString('camera=()', $response->headers->get('Permissions-Policy'));
        }
    }

    public function test_admin_login_is_limited_per_ip_across_different_emails(): void
    {
        User::factory()->create(['email' => 'kaltrina@example.com', 'password' => 'secret-password']);

        // 20 wrong attempts spread over different emails (4 each, under the per-email limit).
        foreach (range(1, 20) as $i) {
            $this->post(route('admin.login.store'), [
                'email' => 'guess'.intdiv($i, 4).'@example.com',
                'password' => 'wrong',
            ]);
        }

        // Even the right password is now refused from this IP.
        $this->post(route('admin.login.store'), ['email' => 'kaltrina@example.com', 'password' => 'secret-password'])
            ->assertSessionHasErrors(['email' => 'Shumë përpjekje. Provoni përsëri pas 15 minutash.']);
        $this->assertGuest();

        // Another visitor is not affected.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])
            ->post(route('admin.login.store'), ['email' => 'kaltrina@example.com', 'password' => 'secret-password'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_forwarded_host_headers_cannot_change_generated_links(): void
    {
        $this->get(route('home'), ['X-Forwarded-Host' => 'evil.example.com'])
            ->assertOk()
            ->assertDontSee('evil.example.com');
    }

    public function test_robots_txt_keeps_admin_and_confirmation_pages_out_of_search(): void
    {
        $robots = file_get_contents(public_path('robots.txt'));

        $this->assertStringContainsString('Disallow: /admin', $robots);
        $this->assertStringContainsString('Disallow: /rezervimi/', $robots);
        $this->assertStringContainsString('Disallow: /anetaresimi/', $robots);
    }

    public function test_the_booking_form_explains_how_personal_data_is_used(): void
    {
        $this->get(route('home'))->assertSeeText('Emri dhe numri juaj përdoren vetëm nga studio për këtë rezervim');
    }
}
