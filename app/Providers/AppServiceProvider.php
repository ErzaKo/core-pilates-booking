<?php

namespace App\Providers;

use App\Enums\MembershipStatus;
use App\Models\Membership;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Booking attempts allowed from one IP address. Generous on purpose: in Kosovo
     * many phones on the same mobile network share one public IP, and bots are
     * already stopped by the honeypot and the form timer (ProtectAgainstSpam).
     */
    public const BOOKINGS_PER_MINUTE = 10;

    public const BOOKINGS_PER_DAY = 100;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Dates in Albanian, e.g. "e hënë, 30 nëntor".
        Carbon::setLocale(config('app.locale'));

        // Live site: every link uses https, and risky database commands
        // (e.g. migrate:fresh, which wipes all bookings) are refused.
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
        DB::prohibitDestructiveCommands($this->app->isProduction());

        $this->configureRateLimits();

        // Badge in the admin menu: monthly packages still waiting for payment.
        View::composer('layouts.admin', function ($view) {
            $view->with('pendingPayments', auth()->check()
                ? Membership::where('status', MembershipStatus::Pending)->whereDate('ends_on', '>=', today())->count()
                : 0);
        });
    }

    /**
     * Public booking forms: enough for a family booking together, too few for
     * a bot to fill the classes. Shows a friendly message instead of an error page.
     */
    private function configureRateLimits(): void
    {
        RateLimiter::for('bookings', function (Request $request) {
            $tooMany = fn () => back()->withInput()->withErrors([
                'booking' => 'Keni bërë shumë rezervime për pak kohë. Ju lutem provoni përsëri më vonë ose na telefononi.',
            ]);

            return [
                Limit::perMinute(self::BOOKINGS_PER_MINUTE)->by('minute|'.$request->ip())->response($tooMany),
                Limit::perDay(self::BOOKINGS_PER_DAY)->by('day|'.$request->ip())->response($tooMany),
            ];
        });
    }
}
