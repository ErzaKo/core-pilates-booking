<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_pages_show_the_albanian_404_page(): void
    {
        $this->get('/nuk-ekziston')
            ->assertNotFound()
            ->assertSeeText('Faqja nuk u gjet')
            ->assertSeeText('Kthehu te rezervimet')
            ->assertSee('images/logo.png')
            ->assertSee('noindex', false);
    }

    public function test_an_expired_form_shows_the_albanian_419_page(): void
    {
        Route::post('/_test/expired', fn () => abort(419));

        $this->post('/_test/expired')
            ->assertStatus(419)
            ->assertSeeText('Faqja ka skaduar')
            ->assertSeeText('Provo përsëri');
    }

    public function test_server_errors_show_a_friendly_page_without_technical_details(): void
    {
        config(['app.debug' => false]);
        Route::get('/_test/boom', fn () => throw new \RuntimeException('secret internal detail'));

        $this->get('/_test/boom')
            ->assertStatus(500)
            ->assertSeeText('Diçka shkoi keq')
            ->assertSeeText('+383 48 566 092')
            ->assertDontSee('secret internal detail');
    }

    public function test_albanian_and_kosovo_time_are_the_defaults_without_any_env_settings(): void
    {
        // The live server has no .env file: the built-in defaults must be right.
        $config = file_get_contents(base_path('config/app.php'));

        $this->assertStringContainsString("env('APP_LOCALE', 'sq')", $config);
        $this->assertStringContainsString("env('APP_TIMEZONE', 'Europe/Belgrade')", $config);
    }

    public function test_destructive_database_commands_are_blocked_in_production(): void
    {
        $this->app['env'] = 'production';
        (new AppServiceProvider($this->app))->boot();

        $this->artisan('migrate:fresh', ['--force' => true])->assertFailed();

        $this->assertTrue(Schema::hasTable('users'));
        $this->assertSame(0, User::count());
    }
}
