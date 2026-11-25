<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Creates an admin account (or resets the password of an existing one).
 * Run on the server so real passwords never end up in the code or on GitHub:
 *
 *   php artisan admin:create
 */
class CreateAdmin extends Command
{
    protected $signature = 'admin:create
                            {--name= : Full name}
                            {--email= : Login email}
                            {--password= : Password (asked for securely if left out)}';

    protected $description = 'Create a studio admin account, or reset the password of an existing one';

    public function handle(): int
    {
        $email = $this->option('email') ?? text('Email', required: true);
        $existing = User::where('email', $email)->first();

        $name = $this->option('name')
            ?? $existing?->name
            ?? text('Full name', required: true);

        $password = $this->option('password') ?? password('Password (min. 10 characters)', required: true);

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            [
                'name' => ['required', 'string', 'max:100'],
                'email' => ['required', 'email', 'max:255'],
                'password' => ['required', Password::min(10)],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => $password]);

        $this->info($existing
            ? "Password updated for {$name} ({$email})."
            : "Admin account created for {$name} ({$email}).");

        return self::SUCCESS;
    }
}
