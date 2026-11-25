<?php

namespace App\Support;

/**
 * Normalizes phone numbers to one format (+38344123456) so the same person
 * is recognized however they type their number:
 *   "044 123 456", "044-123-456", "+383 44 123 456", "00383 44 123 456", "44123456".
 * Foreign numbers are accepted when written with + or 00 (e.g. diaspora clients).
 */
final class PhoneNumber
{
    private const KOSOVO = '383';

    public static function normalize(?string $input): ?string
    {
        if ($input === null) {
            return null;
        }

        $raw = trim($input);

        if ($raw === '' || preg_match('/[^\d\s\-\.\(\)\+]/', $raw)) {
            return null;
        }

        $hasPlus = str_starts_with($raw, '+');
        $digits = preg_replace('/\D/', '', $raw);

        if ($hasPlus || str_starts_with($digits, '00')) {
            $international = $hasPlus ? $digits : substr($digits, 2);

            return self::validInternational($international);
        }

        // 383 44 123 456 typed without the +
        if (str_starts_with($digits, self::KOSOVO) && strlen($digits) === 11) {
            return '+'.$digits;
        }

        // Local Kosovo formats: 044 123 456 (9 digits) or 44 123 456 (8 digits).
        if (strlen($digits) === 9 && $digits[0] === '0') {
            return '+'.self::KOSOVO.substr($digits, 1);
        }

        if (strlen($digits) === 8 && $digits[0] !== '0') {
            return '+'.self::KOSOVO.$digits;
        }

        return null;
    }

    private static function validInternational(string $digits): ?string
    {
        if ($digits === '' || $digits[0] === '0') {
            return null;
        }

        // Kosovo numbers have exactly 8 digits after +383.
        if (str_starts_with($digits, self::KOSOVO)) {
            return strlen($digits) === 11 ? '+'.$digits : null;
        }

        // Other countries: E.164 allows up to 15 digits.
        return strlen($digits) >= 8 && strlen($digits) <= 15 ? '+'.$digits : null;
    }
}
