<?php

namespace Tests\Feature\Api;

use App\Enums\ImportSource;
use App\Models\AnalysisRun;
use App\Models\Department;
use App\Models\User;
use App\Services\Import\WorkloadImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Support\FakeOpenRouter;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ai.openrouter.api_key' => 'sk-or-v1-kunci-tes', 'ai.simulate_failure_rate' => 0]);
        Http::preventStrayRequests();
        Sleep::fake();
        $this->user = User::factory()->create(['email' => 'demo@ptabc.test', 'password' => 'Demo#2026!']);
    }

    private function seedAnalysedData(): void
    {
        Http::fake(['openrouter.ai/*' => FakeOpenRouter::smart()]);
        app(WorkloadImporter::class)->import(database_path('data/workload_assessment_dataset.xlsx'), 'dataset.xlsx', ImportSource::Sample);
        $this->artisan('workload:analyze')->assertSuccessful();
    }

    private function token(array $abilities = ['read'], ?\DateTimeInterface $expiresAt = null): string
    {
        return $this->user->createToken('tes', $abilities, $expiresAt ?? now()->addHours(8))->plainTextToken;
    }

    /** @return array<string, string> */
    private function bearer(string $token): array
    {
        return ['Authorization' => "Bearer {$token}", 'Accept' => 'application/json'];
    }

    public function test_login_returns_a_read_only_token_that_expires_in_eight_hours(): void
    {
        $response = $this->postJson('/api/v1/login', ['email' => 'demo@ptabc.test', 'password' => 'Demo#2026!', 'device_name' => 'Pixel 8'])
            ->assertCreated()
            ->assertJsonStructure(['token', 'token_type', 'expires_at', 'user' => ['name', 'email']]);

        $token = PersonalAccessToken::sole();
        $this->assertSame(['read'], $token->abilities);
        $this->assertEqualsWithDelta(now()->addHours(8)->timestamp, $token->expires_at->timestamp, 5);
        $this->assertNotEmpty($response->json('token'));
        $this->assertDatabaseHas('audit_logs', ['event' => 'token.created', 'user_id' => $this->user->id]);
    }

    public function test_wrong_credentials_get_one_generic_message(): void
    {
        $wrongPassword = $this->postJson('/api/v1/login', ['email' => 'demo@ptabc.test', 'password' => 'salah'])->assertStatus(422);
        $unknownEmail = $this->postJson('/api/v1/login', ['email' => 'tidak-ada@ptabc.test', 'password' => 'salah'])->assertStatus(422);

        $this->assertSame('Email atau kata sandi salah.', $wrongPassword->json('message'));
        $this->assertSame($wrongPassword->json('message'), $unknownEmail->json('message'));
        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_login_attempts_are_limited(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/v1/login', ['email' => 'demo@ptabc.test', 'password' => 'salah'])->assertStatus(422);
        }

        $this->postJson('/api/v1/login', ['email' => 'demo@ptabc.test', 'password' => 'Demo#2026!'])->assertStatus(429);
    }

    public function test_every_read_endpoint_requires_a_token(): void
    {
        foreach (['me', 'dashboard', 'activities', 'groups', 'departments', 'employees'] as $endpoint) {
            $this->getJson("/api/v1/{$endpoint}")->assertUnauthorized();
        }
    }

    public function test_a_token_without_the_read_ability_is_refused(): void
    {
        $this->getJson('/api/v1/me', $this->bearer($this->token(['lainnya'])))->assertForbidden();
    }

    public function test_an_expired_token_is_refused(): void
    {
        $this->getJson('/api/v1/me', $this->bearer($this->token(expiresAt: now()->subMinute())))->assertUnauthorized();
    }

    public function test_logout_revokes_the_token(): void
    {
        $token = $this->token();

        $this->postJson('/api/v1/logout', [], $this->bearer($token))->assertNoContent();
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/me', $this->bearer($token))->assertUnauthorized();
        $this->assertDatabaseHas('audit_logs', ['event' => 'token.revoked']);
    }

    public function test_a_token_cannot_change_data(): void
    {
        $this->seedAnalysedData();
        $headers = $this->bearer($this->token());
        $runs = AnalysisRun::count();

        // Tidak ada endpoint API untuk mengubah data, dan token API tidak berlaku di route website.
        $this->postJson('/api/v1/activities', [], $headers)->assertStatus(405);
        $this->postJson('/analysis', [], $headers)->assertUnauthorized();
        $this->postJson('/import/sample', [], $headers)->assertUnauthorized();

        $this->assertSame($runs, AnalysisRun::count());
    }

    public function test_me_returns_only_the_fields_the_app_needs(): void
    {
        $this->getJson('/api/v1/me', $this->bearer($this->token()))
            ->assertOk()
            ->assertExactJson(['name' => $this->user->name, 'email' => 'demo@ptabc.test']);
    }

    public function test_dashboard_numbers_come_from_the_program(): void
    {
        $this->seedAnalysedData();

        $json = $this->getJson('/api/v1/dashboard', $this->bearer($this->token()))->assertOk()->json();

        $this->assertSame(16.7836, $json['totals']['fte']);
        $this->assertSame(60, $json['totals']['activity_count']);
        $this->assertCount(4, $json['departments']);
        $this->assertSame('fresh', $json['company_conclusion']['status']);
        $this->assertNotEmpty($json['company_conclusion']['priorities']);
    }

    public function test_activities_are_paginated_filtered_and_detailed(): void
    {
        $this->seedAnalysedData();
        $headers = $this->bearer($this->token());
        $finance = Department::where('name', 'Finance')->sole();

        $page = $this->getJson('/api/v1/activities?per_page=500&department='.$finance->id, $headers)->assertOk()->json();
        $this->assertSame(50, $page['meta']['per_page'], 'per_page dibatasi 50');
        $this->assertSame(15, $page['meta']['total']);

        $this->getJson('/api/v1/activities/ACT-0001', $headers)
            ->assertOk()
            ->assertJsonPath('code', 'ACT-0001')
            ->assertJsonPath('fte', 0.1458)
            ->assertJsonStructure(['reason', 'recommendation', 'group' => ['code', 'name'], 'employee' => ['code', 'name'], 'saving', 'prompt_version']);
    }

    public function test_groups_departments_and_employees_have_details_with_conclusions(): void
    {
        $this->seedAnalysedData();
        $headers = $this->bearer($this->token());
        $finance = Department::where('name', 'Finance')->sole();

        $groupCode = $this->getJson('/api/v1/groups', $headers)->assertOk()->json('data.0.code');
        $this->getJson("/api/v1/groups/{$groupCode}", $headers)->assertOk()->assertJsonStructure(['code', 'name', 'fte', 'saving', 'members']);

        $this->getJson('/api/v1/departments', $headers)->assertOk()->assertJsonCount(4, 'data');
        $this->getJson("/api/v1/departments/{$finance->id}", $headers)
            ->assertOk()
            ->assertJsonPath('fte', 4.19)
            ->assertJsonStructure(['conclusion' => ['status', 'summary', 'priorities'], 'employees']);

        $this->getJson('/api/v1/employees', $headers)->assertOk()->assertJsonCount(20, 'data');
        $this->getJson('/api/v1/employees/EMP-001', $headers)
            ->assertOk()
            ->assertJsonPath('fte', 0.8458)
            ->assertJsonStructure(['conclusion' => ['status', 'summary', 'priorities'], 'activities']);
    }

    public function test_errors_are_json_without_internal_details(): void
    {
        $headers = $this->bearer($this->token());

        $response = $this->getJson('/api/v1/activities/ACT-9999', $headers)
            ->assertNotFound()
            ->assertExactJson(['message' => 'Data tidak ditemukan.']);

        $this->assertStringNotContainsString('App\\Models', $response->getContent());
    }
}
