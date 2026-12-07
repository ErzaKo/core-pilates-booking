<?php

use App\Http\Middleware\ProtectAgainstSpam;
use App\Http\Middleware\RedirectToCanonicalHost;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Not logged in → admin login page. Already logged in → admin dashboard.
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));

        // Railway (like most hosts) sits behind a proxy. Trust it so the app
        // sees each visitor's real IP (the per-IP rate limits rely on it) and
        // that the visit was https. The forwarded host/port are NOT trusted,
        // so nobody can make the app build links to another domain.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO,
        );

        // Outside local development, only answer to the site's own domain (APP_URL),
        // its other addresses (which get redirected to it, see below), and
        // Railway's health checker, which calls /up with its own hostname.
        $middleware->trustHosts(at: fn () => [
            '^healthcheck\.railway\.app$',
            ...array_map(fn (string $host) => '^'.preg_quote($host).'$', config('app.redirect_hosts')),
        ]);
        $middleware->append(RedirectToCanonicalHost::class);

        $middleware->web(append: [
            SecurityHeaders::class,
        ]);

        $middleware->alias([
            'spam' => ProtectAgainstSpam::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
