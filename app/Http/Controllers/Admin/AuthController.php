<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Login for the studio owners. There is no registration: accounts are
 * created from the terminal with `php artisan admin:create`.
 */
class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const MAX_ATTEMPTS_PER_IP = 20;

    public function create(): View
    {
        return view('admin.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Ju lutem shkruani email-in.',
            'email.email' => 'Email-i nuk është i saktë.',
            'password.required' => 'Ju lutem shkruani fjalëkalimin.',
        ]);

        // Two limits: per email (guessing one person's password) and per IP
        // (trying many different emails from the same connection).
        $throttleKey = Str::lower($credentials['email']).'|'.$request->ip();
        $ipKey = 'admin-login-ip|'.$request->ip();

        foreach ([[$throttleKey, self::MAX_ATTEMPTS], [$ipKey, self::MAX_ATTEMPTS_PER_IP]] as [$key, $max]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

                throw ValidationException::withMessages([
                    'email' => "Shumë përpjekje. Provoni përsëri pas {$minutes} minutash.",
                ]);
            }
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60 * 5);
            RateLimiter::hit($ipKey, 60 * 15);

            throw ValidationException::withMessages([
                'email' => 'Email-i ose fjalëkalimi është i gabuar.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
