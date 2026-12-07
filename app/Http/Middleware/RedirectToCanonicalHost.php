<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The site has one real address: APP_URL. Visitors who arrive through another
 * of its addresses (www., the old Railway link) are sent there, keeping the path.
 */
class RedirectToCanonicalHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $canonical = parse_url((string) config('app.url'), PHP_URL_HOST);

        // Machines are not redirected: Railway's health check (/up), and the nightly
        // backup (/backup), whose secret token curl would drop on a redirect.
        if (app()->isLocal() || ! $canonical || $request->getHost() === $canonical || $request->is('up', 'backup')) {
            return $next($request);
        }

        $target = rtrim((string) config('app.url'), '/').$request->getRequestUri();

        // 308 keeps a form submission a POST; plain page visits get the usual 301.
        return redirect()->away($target, $request->isMethodSafe() ? 301 : 308);
    }
}
