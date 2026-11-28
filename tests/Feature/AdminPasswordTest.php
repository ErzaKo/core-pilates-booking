<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPasswordTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['password' => 'temporary-pass-123']);
    }

    public function test_guests_cannot_change_passwords(): void
    {
        $this->get(route('admin.password.edit'))->assertRedirect(route('admin.login'));
        $this->put(route('admin.password.update'))->assertRedirect(route('admin.login'));
    }

    public function test_the_page_is_linked_from_the_menu_and_shows_the_form(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertSee(route('admin.password.edit'));

        $this->get(route('admin.password.edit'))
            ->assertOk()
            ->assertSee('Ndrysho fjalëkalimin')
            ->assertSee('autocomplete="new-password"', false);
    }

    public function test_an_admin_can_replace_the_temporary_password(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.password.update'), [
                'current_password' => 'temporary-pass-123',
                'password' => 'my-own-secret-pass',
                'password_confirmation' => 'my-own-secret-pass',
            ])
            ->assertRedirect(route('admin.password.edit'))
            ->assertSessionHas('status', 'Fjalëkalimi u ndryshua me sukses.');

        $this->assertTrue(Hash::check('my-own-secret-pass', $this->admin->fresh()->password));
    }

    public function test_the_new_password_works_for_logging_in(): void
    {
        $this->actingAs($this->admin)->put(route('admin.password.update'), [
            'current_password' => 'temporary-pass-123',
            'password' => 'my-own-secret-pass',
            'password_confirmation' => 'my-own-secret-pass',
        ]);
        $this->post(route('admin.logout'));

        $this->post(route('admin.login.store'), ['email' => $this->admin->email, 'password' => 'temporary-pass-123'])
            ->assertSessionHasErrors('email');
        $this->post(route('admin.login.store'), ['email' => $this->admin->email, 'password' => 'my-own-secret-pass'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_the_current_password_must_be_correct(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.password.update'), [
                'current_password' => 'wrong',
                'password' => 'my-own-secret-pass',
                'password_confirmation' => 'my-own-secret-pass',
            ])
            ->assertSessionHasErrors(['current_password' => 'Fjalëkalimi aktual nuk është i saktë.']);

        $this->assertTrue(Hash::check('temporary-pass-123', $this->admin->fresh()->password));
    }

    public function test_the_new_password_must_be_long_confirmed_and_different(): void
    {
        $this->actingAs($this->admin);

        $this->put(route('admin.password.update'), [
            'current_password' => 'temporary-pass-123', 'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors(['password' => 'Fjalëkalimi i ri duhet të ketë të paktën 10 karaktere.']);

        $this->put(route('admin.password.update'), [
            'current_password' => 'temporary-pass-123', 'password' => 'my-own-secret-pass', 'password_confirmation' => 'typo-secret-pass',
        ])->assertSessionHasErrors(['password' => 'Fjalëkalimet e reja nuk përputhen.']);

        $this->put(route('admin.password.update'), [
            'current_password' => 'temporary-pass-123', 'password' => 'temporary-pass-123', 'password_confirmation' => 'temporary-pass-123',
        ])->assertSessionHasErrors(['password' => 'Fjalëkalimi i ri duhet të jetë ndryshe nga ai aktual.']);
    }
}
