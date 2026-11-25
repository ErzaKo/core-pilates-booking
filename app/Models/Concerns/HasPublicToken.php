<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Gives the model a secret random token on creation, used in public links
 * such as /rezervimi/{token}, so records can't be found by guessing ids.
 */
trait HasPublicToken
{
    public static function bootHasPublicToken(): void
    {
        static::creating(function (self $model) {
            $model->token ??= Str::random(32);
        });
    }
}
