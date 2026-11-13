<?php

namespace Tests\Feature\Analysis;

use App\Enums\AnalysisStatus;
use App\Enums\ImportSource;
use App\Enums\RunStatus;
use App\Models\Activity;
use App\Models\ActivityAnalysis;
use App\Models\ActivityGroup;
use App\Models\AnalysisRun;
use App\Models\Conclusion;
use App\Models\Department;
use App\Models\Employee;
use App\Services\Analysis\AnalysisRunner;
use App\Services\Import\WorkloadImporter;
use App\Services\Import\XlsxReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\Support\FakeOpenRouter;
use Tests\Support\XlsxBuilder;
use Tests\TestCase;

class AnalysisRunnerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ai.openrouter.api_key' => 'sk-or-v1-kunci-tes', 'ai.simulate_failure_rate' => 0]);
        Http::preventStrayRequests();
        Sleep::fake();
        $this->importSample();
    }

    /** Impor dataset contoh; $change mengubah sel tertentu dulu, misalnya ['ACT-0001' => ['volume' => 14]]. */
    private function importSample(array $change = []): void
    {
        $rows = app(XlsxReader::class)->read(database_path('data/workload_assessment_dataset.xlsx'));
        $header = array_map('strval', $rows[0]);

        foreach ($rows as $i => $row) {
            foreach ($change[$row[array_search('activity_id', $header, true)] ?? ''] ?? [] as $column => $value) {
                $rows[$i][array_search($column, $header, true)] = $value;
            }
        }

        $path = XlsxBuilder::make($rows);

        try {
            app(WorkloadImporter::class)->import($path, 'dataset.xlsx', ImportSource::Upload);
        } finally {
            @unlink($path);
        }
    }

    private function runAnalysis(): AnalysisRun
    {
        $run = AnalysisRun::create(['status' => RunStatus::Queued]);

        return app(AnalysisRunner::class)->run($run)->fresh();
    }

    private function expectedSteps(): int
    {
        return 1 + ActivityGroup::count() + 1 + Department::count() + Employee::count();
    }

    public function test_a_full_run_assesses_every_activity_and_writes_every_conclusion(): void
    {
        Http::fake(['openrouter.ai/*' => FakeOpenRouter::smart()]);

        $run = $this->runAnalysis();

        $this->assertSame(RunStatus::Succeeded, $run->status, (string) $run->message);
        $this->assertSame(60, ActivityAnalysis::where('status', AnalysisStatus::Success)->count());
        $this->assertSame(0, Activity::whereNull('activity_group_id')->count());
        $this->assertSame(1 + 4 + 20, Conclusion::count());
        $this->assertSame($this->expectedSteps(), $run->api_calls);
        $this->assertSame([0, 0], [$run->cache_hits, $run->failed_steps]);
        $this->assertSame([$run->total_steps, 100], [$run->done_steps, $run->progressPercent()]);

        foreach (Activity::with('analysis')->get() as $activity) {
            $this->assertEqualsWithDelta(
                $activity->fte * $activity->analysis->automation_level->savingRate(),
                $activity->estimatedFteSaving(),
                1e-12,
                "penghematan {$activity->activity_code} dihitung program",
            );
        }
    }

    public function test_a_second_run_without_changes_makes_zero_api_calls(): void
    {
        Http::fake(['openrouter.ai/*' => FakeOpenRouter::smart()]);
        $this->runAnalysis();
        $sent = count(Http::recorded());

        $second = $this->runAnalysis();

        $this->assertSame(RunStatus::Succeeded, $second->status, (string) $second->message);
        $this->assertSame(0, $second->api_calls);
        $this->assertSame($this->expectedSteps(), $second->cache_hits);
        $this->assertCount($sent, Http::recorded());
    }

    public function test_employee_names_are_never_sent_to_the_ai(): void
    {
        Http::fake(['openrouter.ai/*' => FakeOpenRouter::smart()]);

        $this->runAnalysis();

        $names = Employee::pluck('name');
        foreach (Http::recorded() as [$request]) {
            foreach ($names as $name) {
                $this->assertDoesNotMatchRegularExpression('/\b'.preg_quote($name, '/').'\b/u', $request->body(), "nama {$name} terkirim ke AI");
            }
        }
    }

    public function test_a_failing_group_does_not_stop_the_others(): void
    {
        Http::fake(['openrouter.ai/*' => FakeOpenRouter::smart(
            // 403 (misalnya ditolak moderasi) hanya berlaku untuk isi grup ini, jadi grup lain tetap jalan.
            fn (string $stage, array $data) => $stage === 'analysis' && in_array('ACT-0001', array_column($data['members'], 'code'), true)
                ? Http::response(['error' => ['message' => 'Flagged']], 403)
                : null,
        )]);

        $run = $this->runAnalysis();

        $failedGroup = Activity::where('activity_code', 'ACT-0001')->sole()->group;
        $failedCount = $failedGroup->activities()->count();
        $this->assertSame(RunStatus::Partial, $run->status);
        $this->assertSame(1, $run->failed_steps);
        $this->assertSame($failedCount, ActivityAnalysis::where('status', AnalysisStatus::Failed)->count());
        $this->assertSame(60 - $failedCount, ActivityAnalysis::where('status', AnalysisStatus::Success)->count());
        $this->assertStringContainsString('403', Activity::where('activity_code', 'ACT-0001')->sole()->analysis->error);

        $this->assertNull(Conclusion::where('scope_key', 'company')->first(), 'perusahaan menunggu semua aktivitas selesai');
        $blockedEmployees = Employee::whereHas('activities', fn ($q) => $q->where('activity_group_id', $failedGroup->id))->count();
        $blockedDepartments = Department::whereHas('employees.activities', fn ($q) => $q->where('activity_group_id', $failedGroup->id))->count();
        $this->assertSame((20 - $blockedEmployees) + (4 - $blockedDepartments), Conclusion::count());
    }

    public function test_a_grouping_failure_fails_the_run_and_assesses_nothing(): void
    {
        Http::fake(['openrouter.ai/*' => FakeOpenRouter::smart(
            fn (string $stage) => $stage === 'grouping' ? Http::response(['error' => ['message' => 'No credits']], 402) : null,
        )]);

        $run = $this->runAnalysis();

        $this->assertSame(RunStatus::Failed, $run->status);
        $this->assertStringContainsString('402', $run->message);
        $this->assertSame(0, ActivityGroup::count());
        $this->assertSame(0, ActivityAnalysis::count());
    }

    public function test_changing_one_description_reanalyses_only_its_group(): void
    {
        Http::fake(['openrouter.ai/*' => FakeOpenRouter::smart()]);
        $this->runAnalysis();

        $this->importSample(['ACT-0001' => ['description' => 'Deskripsi baru: mencocokkan invoice dengan purchase order secara manual.']]);
        $run = $this->runAnalysis();

        $this->assertSame(2, $run->api_calls, 'grouping + 1 grup yang berubah; sisanya dari cache');
        $this->assertSame(RunStatus::Succeeded, $run->status, (string) $run->message);
        $this->assertSame(60, ActivityAnalysis::where('status', AnalysisStatus::Success)->count());
    }

    public function test_changing_only_a_volume_reuses_every_assessment(): void
    {
        Http::fake(['openrouter.ai/*' => FakeOpenRouter::smart()]);
        $this->runAnalysis();

        $this->importSample(['ACT-0001' => ['volume' => 14]]);
        $run = $this->runAnalysis();

        $this->assertSame(3, $run->api_calls, 'hanya kesimpulan karyawan, departemen, dan perusahaan yang angkanya berubah');
    }

    public function test_a_permanent_error_stops_the_remaining_steps(): void
    {
        Http::fake(['openrouter.ai/*' => FakeOpenRouter::smart(
            fn (string $stage) => $stage === 'analysis' ? Http::response(['error' => ['message' => 'No credits']], 402) : null,
        )]);

        $run = $this->runAnalysis();

        $this->assertCount(2, Http::recorded(), 'grouping + 1 grup; sisanya tidak dipanggil karena pasti ditolak');
        $this->assertSame(RunStatus::Failed, $run->status);
        $this->assertStringContainsString('dihentikan', $run->message);
        $this->assertStringContainsString('402', $run->message);
        $this->assertSame(60, ActivityAnalysis::where('status', AnalysisStatus::Failed)->count());
        $this->assertSame(0, Conclusion::count());
    }

    public function test_three_failed_steps_in_a_row_stop_the_run(): void
    {
        Http::fake(['openrouter.ai/*' => FakeOpenRouter::smart(
            fn (string $stage) => $stage === 'analysis' ? Http::response('', 503) : null,
        )]);

        $run = $this->runAnalysis();

        $this->assertCount(1 + 3 * 4, Http::recorded(), 'grouping + 3 grup x 4 percobaan, lalu berhenti');
        $this->assertSame(RunStatus::Failed, $run->status);
        $this->assertStringContainsString('berturut-turut', $run->message);
        $this->assertSame(0, ActivityAnalysis::where('status', AnalysisStatus::Processing)->count(), 'tidak ada yang tertinggal berstatus diproses');
    }
}
