<?php

namespace Tests\Feature\Analysis;

use App\Enums\AnalysisStatus;
use App\Enums\AutomationLevel;
use App\Enums\ConclusionScope;
use App\Enums\ImportSource;
use App\Enums\RunStatus;
use App\Jobs\RunAnalysisJob;
use App\Models\Activity;
use App\Models\ActivityGroup;
use App\Models\AnalysisRun;
use App\Models\Conclusion;
use App\Models\User;
use App\Services\Analysis\AnalysisRunner;
use App\Services\Import\WorkloadImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use RuntimeException;
use Tests\Support\FakeOpenRouter;
use Tests\Support\SheetRows;
use Tests\Support\XlsxBuilder;
use Tests\TestCase;

class AnalysisStartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ai.openrouter.api_key' => 'sk-or-v1-kunci-tes', 'ai.simulate_failure_rate' => 0]);
        Http::preventStrayRequests();
        Sleep::fake();
    }

    private function importOneActivity(): void
    {
        $path = XlsxBuilder::make(SheetRows::sheet(SheetRows::row()));

        try {
            app(WorkloadImporter::class)->import($path, 'data.xlsx', ImportSource::Upload);
        } finally {
            @unlink($path);
        }
    }

    private function activeRun(int $minutesAgo = 0): AnalysisRun
    {
        $run = AnalysisRun::create(['status' => RunStatus::Running, 'total_steps' => 5, 'done_steps' => 2]);
        AnalysisRun::whereKey($run->id)->update(['updated_at' => now()->subMinutes($minutesAgo)]);

        return $run->fresh();
    }

    public function test_starting_creates_a_queued_run_and_dispatches_the_job(): void
    {
        Queue::fake();
        $this->importOneActivity();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('analysis.start'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status');

        $run = AnalysisRun::sole();
        $this->assertSame(RunStatus::Queued, $run->status);
        $this->assertSame($user->id, $run->user_id);
        Queue::assertPushed(RunAnalysisJob::class, fn (RunAnalysisJob $job) => $job->runId === $run->id);
        $this->assertDatabaseHas('audit_logs', ['event' => 'analysis.started', 'user_id' => $user->id]);
    }

    public function test_a_second_start_is_refused_while_a_run_is_active(): void
    {
        Queue::fake();
        $this->importOneActivity();
        $this->activeRun();

        $this->actingAs(User::factory()->create())->post(route('analysis.start'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');

        $this->assertSame(1, AnalysisRun::count());
        Queue::assertNothingPushed();
    }

    public function test_a_stale_run_is_released_so_a_new_one_can_start(): void
    {
        Queue::fake();
        $this->importOneActivity();
        $stale = $this->activeRun(minutesAgo: 16);

        $this->actingAs(User::factory()->create())->post(route('analysis.start'))->assertSessionHas('status');

        $this->assertSame(RunStatus::Failed, $stale->fresh()->status);
        $this->assertStringContainsString('tidak merespons', $stale->fresh()->message);
        Queue::assertPushed(RunAnalysisJob::class);
    }

    public function test_cannot_start_without_activities(): void
    {
        Queue::fake();

        $this->actingAs(User::factory()->create())->post(route('analysis.start'))->assertSessionHas('error');

        $this->assertSame(0, AnalysisRun::count());
        Queue::assertNothingPushed();
    }

    public function test_status_returns_the_latest_run_as_json(): void
    {
        $this->activeRun();

        $this->actingAs(User::factory()->create())->getJson(route('analysis.status'))
            ->assertOk()
            ->assertJson(['status' => 'running', 'active' => true, 'done_steps' => 2, 'total_steps' => 5, 'status_label' => 'Sedang berjalan']);
    }

    public function test_status_without_any_run(): void
    {
        $this->actingAs(User::factory()->create())->getJson(route('analysis.status'))
            ->assertOk()
            ->assertJson(['active' => false]);
    }

    public function test_the_job_runs_the_analysis(): void
    {
        Http::fake(['openrouter.ai/*' => FakeOpenRouter::smart()]);
        $this->importOneActivity();
        $run = AnalysisRun::create(['status' => RunStatus::Queued]);

        (new RunAnalysisJob($run->id))->handle(app(AnalysisRunner::class));

        $this->assertSame(RunStatus::Succeeded, $run->fresh()->status);
    }

    public function test_a_crashed_job_marks_its_run_failed(): void
    {
        $run = $this->activeRun();

        (new RunAnalysisJob($run->id))->failed(new RuntimeException('worker mati'));

        $this->assertSame(RunStatus::Failed, $run->fresh()->status);
    }

    public function test_the_command_runs_the_analysis_in_the_terminal(): void
    {
        Http::fake(['openrouter.ai/*' => FakeOpenRouter::smart()]);
        $this->importOneActivity();

        $this->artisan('workload:analyze')->assertSuccessful();

        $this->assertSame(RunStatus::Succeeded, AnalysisRun::sole()->status);
    }

    public function test_dashboard_offers_the_analysis_button(): void
    {
        $this->importOneActivity();

        $this->actingAs(User::factory()->create())->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Jalankan analisis AI');
    }

    public function test_ai_text_is_shown_as_plain_text(): void
    {
        $this->importOneActivity();
        $activity = Activity::sole();
        $group = ActivityGroup::create(['code' => 'xss_test', 'name' => '<script>alert(1)</script>', 'description' => 'Uji escaping.']);
        $activity->update(['activity_group_id' => $group->id]);
        $activity->analysis()->create(['status' => AnalysisStatus::Success, 'automation_level' => AutomationLevel::High, 'reason' => 'Uji.', 'recommendation' => 'Uji.']);

        $this->actingAs(User::factory()->create())->get(route('activities.index'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_ai_text_on_the_dashboard_is_shown_as_plain_text(): void
    {
        $this->importOneActivity();
        Conclusion::create([
            'scope_key' => 'company',
            'scope_type' => ConclusionScope::Company,
            'summary' => 'Ringkasan <script>alert(2)</script> dari AI.',
            'priorities' => [['code' => 'grup_tes', 'reason' => 'Alasan <script>alert(3)</script>.']],
            'facts_hash' => str_repeat('a', 64),
            'source' => 'api',
            'model' => 'model-tes',
            'prompt_version' => 'abcdef123456',
            'generated_at' => now(),
        ]);
        AnalysisRun::create(['status' => RunStatus::Partial, 'message' => 'Pesan <script>alert(4)</script>.']);
        $user = User::factory()->create();

        $page = $this->actingAs($user)->get(route('dashboard'))->assertOk();
        foreach ([2, 3, 4] as $n) {
            $page->assertDontSee("<script>alert({$n})</script>", false)
                ->assertSee("&lt;script&gt;alert({$n})&lt;/script&gt;", false);
        }

        // JSON status dibaca JS lewat textContent; tipe isinya JSON, jadi tidak pernah dirender sebagai HTML.
        $this->actingAs($user)->getJson(route('analysis.status'))
            ->assertHeader('Content-Type', 'application/json')
            ->assertJson(['message' => 'Pesan <script>alert(4)</script>.']);
    }

    public function test_the_analysis_button_is_limited_to_three_presses_per_minute(): void
    {
        Queue::fake();
        $this->importOneActivity();
        $user = User::factory()->create();

        for ($press = 1; $press <= 3; $press++) {
            $this->actingAs($user)->post(route('analysis.start'))->assertRedirect(route('dashboard'));
        }

        $this->actingAs($user)->post(route('analysis.start'))->assertStatus(429);
    }
}
