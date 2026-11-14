<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private function demoUser(): User
    {
        return User::factory()->create(['email' => 'demo@ptabc.test', 'password' => 'Demo#2026!']);
    }

    public function test_login_page_can_be_rendered(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk')->assertSee('Kata sandi');
    }

    public function test_demo_hint_only_shows_in_local_environment(): void
    {
        $this->app['env'] = 'local';
        $this->get('/login')->assertSee('demo@ptabc.test');

        $this->app['env'] = 'production';
        $this->get('/login')->assertDontSee('demo@ptabc.test');
    }

    public function test_user_can_login_and_session_id_changes(): void
    {
        $user = $this->demoUser();
        $this->get('/login');
        $before = session()->getId();

        $this->post('/login', ['email' => 'demo@ptabc.test', 'password' => 'Demo#2026!'])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($before, session()->getId());
        $this->assertDatabaseHas('audit_logs', ['event' => 'login.succeeded', 'user_id' => $user->id]);
    }

    public function test_email_is_trimmed_and_case_insensitive(): void
    {
        $user = $this->demoUser();

        $this->post('/login', ['email' => '  DEMO@PTABC.TEST ', 'password' => 'Demo#2026!']);

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_and_unknown_email_get_the_same_message(): void
    {
        $this->demoUser();

        $this->post('/login', ['email' => 'demo@ptabc.test', 'password' => 'salah'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
        $this->post('/login', ['email' => 'tidakada@ptabc.test', 'password' => 'salah'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);

        $this->assertGuest();
    }

    public function test_failed_login_is_logged_without_the_password(): void
    {
        $this->demoUser();

        $this->post('/login', ['email' => 'demo@ptabc.test', 'password' => 'tebakan-rahasia']);

        $this->assertDatabaseHas('audit_logs', ['event' => 'login.failed']);
        $raw = DB::table('audit_logs')->pluck('context')->implode(' ');
        $this->assertStringContainsString('demo@ptabc.test', $raw);
        $this->assertStringNotContainsString('tebakan-rahasia', $raw);
    }

    public function test_login_locks_after_five_failures_even_when_letter_case_changes(): void
    {
        $this->demoUser();
        foreach (['demo@ptabc.test', 'DEMO@ptabc.test', 'Demo@PTABC.test', 'demo@PTABC.TEST', 'DEMO@PTABC.TEST'] as $email) {
            $this->post('/login', ['email' => $email, 'password' => 'salah']);
        }

        $this->post('/login', ['email' => 'demo@ptabc.test', 'password' => 'Demo#2026!'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertStringStartsWith('Terlalu banyak percobaan masuk.', session('errors')->first('email'));
        $this->assertDatabaseHas('audit_logs', ['event' => 'login.locked']);
    }

    public function test_login_posts_are_capped_per_ip_even_with_different_emails(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $this->post('/login', ['email' => "orang{$i}@ptabc.test", 'password' => 'salah'])->assertStatus(302);
        }

        $this->post('/login', ['email' => 'orang21@ptabc.test', 'password' => 'salah'])->assertStatus(429);
        $this->assertSame(20, DB::table('audit_logs')->count());
    }

    public function test_very_long_email_gets_a_validation_message(): void
    {
        $this->post('/login', ['email' => str_repeat('a', 300).'@ptabc.test', 'password' => 'x'])
            ->assertStatus(302)
            ->assertSessionHasErrors(['email' => 'Email terlalu panjang.']);
    }

    public function test_html_in_returned_input_is_escaped(): void
    {
        $this->from('/login')->followingRedirects()
            ->post('/login', ['email' => '<script>alert(1)</script>', 'password' => 'x'])
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_logout_only_works_with_post(): void
    {
        $user = $this->demoUser();

        $this->actingAs($user)->get('/logout')->assertStatus(405);
        $this->assertAuthenticatedAs($user);

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['event' => 'logout', 'user_id' => $user->id]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_dashboard_shows_empty_state_guidance(): void
    {
        $this->actingAs($this->demoUser())->get('/')
            ->assertOk()
            ->assertSee('Belum ada data. Impor file Excel terlebih dahulu.');
    }
}
