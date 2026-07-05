<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds the single portfolio administrator. Credentials come from the environment
 * (ADMIN_EMAIL / ADMIN_PASSWORD) so they never live in version control; sensible
 * local defaults keep first-run onboarding frictionless.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) env('ADMIN_EMAIL', 'admin@portfolio.test');

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => (string) env('ADMIN_NAME', 'Portfolio Admin'),
                'password' => Hash::make((string) env('ADMIN_PASSWORD', 'password')),
            ],
        );
    }
}
