<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stops bots on the public booking forms (clients have no account, so this
 * is the main defence against fake bookings filling up classes).
 *
 * Every protected form includes <x-spam-protection />, which adds:
 *  - a hidden "website" field real people never see; bots fill it in;
 *  - an encrypted timestamp of when the form was shown; people need a few
 *    seconds to type their details, bots submit instantly.
 */
class ProtectAgainstSpam
{
    public const HONEYPOT = 'website';

    public const TIMESTAMP = '_form_time';

    /** Faster than this is not a person typing name, surname and phone. */
    public const MIN_SECONDS = 2;

    /** Older forms must be reloaded (stops reusing one timestamp forever). */
    public const MAX_HOURS = 12;

    public function handle(Request $request, Closure $next): Response
    {
        $reason = $this->spamReason($request);

        if ($reason !== null) {
            Log::notice('Blocked booking form submission', ['reason' => $reason, 'ip' => $request->ip()]);

            return back()->withInput($request->except(self::HONEYPOT, self::TIMESTAMP))->withErrors([
                'booking' => $reason === 'expired'
                    ? 'Faqja ka qëndruar e hapur shumë gjatë. Ju lutem rifreskoni faqen dhe provoni përsëri.'
                    : 'Diçka shkoi keq. Ju lutem provoni përsëri.',
            ]);
        }

        return $next($request);
    }

    private function spamReason(Request $request): ?string
    {
        if (filled($request->input(self::HONEYPOT))) {
            return 'honeypot';
        }

        try {
            $shownAt = (int) Crypt::decryptString((string) $request->input(self::TIMESTAMP));
        } catch (DecryptException) {
            return 'missing-timestamp';
        }

        $seconds = now()->getTimestamp() - $shownAt;

        if ($seconds < self::MIN_SECONDS) {
            return 'too-fast';
        }

        if ($seconds > self::MAX_HOURS * 3600) {
            return 'expired';
        }

        return null;
    }

    /**
     * The hidden fields for a form, as rendered by <x-spam-protection />.
     *
     * @return array<string, string>
     */
    public static function fields(?int $shownAt = null): array
    {
        return [
            self::HONEYPOT => '',
            self::TIMESTAMP => Crypt::encryptString((string) ($shownAt ?? now()->getTimestamp())),
        ];
    }
}
