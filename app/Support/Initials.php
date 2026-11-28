<?php

namespace App\Support;

final class Initials
{
    /**
     * "Kaltrina Zejnullahu" → "KZ". Ignores anything that isn't a letter,
     * e.g. "Admin (dev)" → "AD".
     */
    public static function from(string $name): string
    {
        preg_match_all('/\p{L}+/u', $name, $words);

        return collect($words[0])
            ->take(2)
            ->map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');
    }
}
