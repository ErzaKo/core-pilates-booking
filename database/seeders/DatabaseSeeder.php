<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(StudioSeeder::class);

        // Test login for local development only. Real admin accounts are
        // created on the server with `php artisan admin:create`.
        if (app()->environment('local')) {
            User::updateOrCreate(
                ['email' => 'admin@example.com'],
                ['name' => 'Admin (dev)', 'password' => 'password'],
            );
        }
    }
}
