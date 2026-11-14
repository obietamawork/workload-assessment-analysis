<?php

namespace Tests\Feature\Web;

use App\Enums\ImportSource;
use App\Models\Activity;
use App\Services\Import\WorkloadImporter;
use App\Services\Reporting\WorkloadReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\Support\FakeOpenRouter;
use Tests\TestCase;

class WorkloadReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ai.openrouter.api_key' => 'sk-or-v1-kunci-tes', 'ai.simulate_failure_rate' => 0]);
        Http::preventStrayRequests();
        Sleep::fake();
        Http::fake(['openrouter.ai/*' => FakeOpenRouter::smart()]);
        app(WorkloadImporter::class)->import(database_path('data/workload_assessment_dataset.xlsx'), 'dataset.xlsx', ImportSource::Sample);
    }

    private function report(): WorkloadReport
    {
        return app(WorkloadReport::class);
    }

    public function test_department_totals_match_the_expected_values(): void
    {
        $fte = $this->report()->departments()->mapWithKeys(fn (array $d) => [$d['name'] => number_format($d['fte'], 4, '.', '')])->all();

        $this->assertEquals(['Finance' => '4.1900', 'Sales' => '4.5106', 'Purchasing' => '4.1213', 'HR' => '3.9617'], $fte);
        $this->assertSame('16.7836', number_format($this->report()->totals()['fte'], 4, '.', ''));
    }

    public function test_group_totals_add_up_and_level_consistency_is_flagged(): void
    {
        $this->artisan('workload:analyze')->assertSuccessful();
        $report = $this->report();

        $this->assertEqualsWithDelta($report->totals()['fte'], $report->groups()->sum('fte'), 1e-9);
        $this->assertEqualsWithDelta($report->totals()['saving'], $report->groups()->sum('saving'), 1e-9);

        foreach ($report->groups() as $group) {
            $levels = Activity::with('analysis')->where('activity_group_id', $group['id'])->get()
                ->map(fn (Activity $a) => $a->analysis->automation_level->value)->unique();
            $this->assertSame($levels->count() === 1, $group['consistent'], "konsistensi grup {$group['code']}");
        }
    }

    public function test_a_conclusion_is_fresh_after_analysis_and_stale_after_the_numbers_change(): void
    {
        $this->artisan('workload:analyze')->assertSuccessful();
        $this->assertSame('fresh', $this->report()->conclusion('company')['status']);

        Activity::where('activity_code', 'ACT-0001')->update(['volume' => 70, 'annual_minutes' => 175000, 'fte' => 175000 / 120000]);

        $this->assertSame('stale', $this->report()->conclusion('company')['status']);
    }

    public function test_a_conclusion_waits_while_the_analysis_is_incomplete(): void
    {
        $this->assertSame('waiting', $this->report()->conclusion('company')['status']);
    }
}
