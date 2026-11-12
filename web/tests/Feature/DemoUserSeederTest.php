<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_demo_user_with_hashed_password_outside_production(): void
    {
        $this->seed(DemoUserSeeder::class);

        $user = User::where('email', 'demo@ptabc.test')->firstOrFail();
        $this->assertNotSame('Demo#2026!', $user->password);
        $this->assertTrue(Hash::check('Demo#2026!', $user->password));
    }

    public function test_does_not_create_demo_user_in_production(): void
    {
        $this->app['env'] = 'production';

        // Seeder dipanggil langsung. Kalau lewat $this->seed(), perintah db:seed
        // berhenti sendiri di production, sehingga tes lulus karena alasan yang salah.
        $this->app->make(DemoUserSeeder::class)->run();

        $this->assertDatabaseMissing('users', ['email' => 'demo@ptabc.test']);
    }

    public function test_running_twice_keeps_a_single_demo_user(): void
    {
        $this->seed(DemoUserSeeder::class);
        $this->seed(DemoUserSeeder::class);

        $this->assertSame(1, User::where('email', 'demo@ptabc.test')->count());
    }
}
