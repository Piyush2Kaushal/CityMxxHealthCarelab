<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Credentials come from .env so real passwords never live in git.
        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@citymaxx.com')],
            [
                'name'      => env('ADMIN_NAME', 'Super Admin'),
                'password'  => env('ADMIN_PASSWORD', 'ChangeMe@2026'),
                'role'      => User::ROLE_SUPER_ADMIN,
                'is_active' => true,
            ]
        );
    }
}
