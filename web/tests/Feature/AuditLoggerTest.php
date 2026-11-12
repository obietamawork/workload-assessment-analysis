<?php

namespace Tests\Feature;

use App\Enums\AuditEvent;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditLoggerTest extends TestCase
{
    use RefreshDatabase;

    public function test_records_event_with_user_and_ip(): void
    {
        $user = User::factory()->create();

        $log = app(AuditLogger::class)->record(AuditEvent::LoginSucceeded, $user);

        $this->assertSame(AuditEvent::LoginSucceeded, $log->event);
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame('127.0.0.1', $log->ip_address);
        $this->assertDatabaseHas('audit_logs', ['event' => 'login.succeeded', 'user_id' => $user->id]);
    }

    public function test_hides_sensitive_values_including_nested_and_any_letter_case(): void
    {
        $log = app(AuditLogger::class)->record(AuditEvent::LoginFailed, null, [
            'email' => 'demo@ptabc.test',
            'Password' => 'rahasia-sekali',
            'request' => ['api_key' => 'sk-or-v1-contoh', 'token' => 'tok-123'],
        ]);

        $this->assertSame('demo@ptabc.test', $log->context['email']);
        $this->assertSame('[disembunyikan]', $log->context['Password']);
        $this->assertSame('[disembunyikan]', $log->context['request']['api_key']);
        $this->assertSame('[disembunyikan]', $log->context['request']['token']);

        $raw = (string) DB::table('audit_logs')->value('context');
        $this->assertStringNotContainsString('rahasia-sekali', $raw);
        $this->assertStringNotContainsString('sk-or-v1-contoh', $raw);
        $this->assertStringNotContainsString('tok-123', $raw);
    }

    public function test_truncates_very_long_user_agent(): void
    {
        $this->app->instance('request', Request::create('/', 'GET', server: [
            'HTTP_USER_AGENT' => str_repeat('A', 1000),
            'REMOTE_ADDR' => '10.0.0.5',
        ]));

        $log = app(AuditLogger::class)->record(AuditEvent::Logout);

        $this->assertSame(255, mb_strlen($log->user_agent));
        $this->assertSame('10.0.0.5', $log->ip_address);
    }
}
