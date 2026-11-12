<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('Akun demo tidak dibuat di lingkungan production.');

            return;
        }

        // Password di-hash otomatis oleh cast "hashed" di model User.
        User::updateOrCreate(
            ['email' => config('demo.email')],
            ['name' => config('demo.name'), 'password' => config('demo.password')],
        );
    }
}
