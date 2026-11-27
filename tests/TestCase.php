<?php

namespace Tests;

use App\Http\Middleware\ProtectAgainstSpam;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Adds the hidden anti-bot fields a real public form sends, as if the
     * form was shown 10 seconds ago (a person typing their details).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function asHumanForm(array $data): array
    {
        return [...ProtectAgainstSpam::fields(now()->getTimestamp() - 10), ...$data];
    }
}
