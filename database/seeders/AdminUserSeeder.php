<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    /**
     * Create the first admin from ADMIN_* values in .env.
     * If ADMIN_PASSWORD is empty, a random password is generated and printed once.
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@example.com');

        if (User::where('email', $email)->exists()) {
            $this->command?->info("Admin {$email} already exists — skipped.");

            return;
        }

        $password = env('ADMIN_PASSWORD') ?: Str::password(16, symbols: false);

        User::create([
            'name' => env('ADMIN_NAME', 'JVL Admin'),
            'email' => $email,
            'password' => $password,
            'is_admin' => true,
        ]);

        $this->command?->warn("Admin login: {$email}");
        if (! env('ADMIN_PASSWORD')) {
            $this->command?->warn("Generated password: {$password}  (save it now — it won't be shown again)");
        }
    }
}
