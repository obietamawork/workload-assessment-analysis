<?php

namespace Tests\Feature\Import;

use App\Enums\ImportSource;
use App\Models\Activity;
use App\Services\Import\WorkloadImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SampleDatasetFteTest extends TestCase
{
    use RefreshDatabase;

    private array $expected;

    protected function setUp(): void
    {
        parent::setUp();
        $this->expected = json_decode(file_get_contents(base_path('tests/Fixtures/expected-fte.json')), true, flags: JSON_THROW_ON_ERROR);
        app(WorkloadImporter::class)->import(database_path('data/workload_assessment_dataset.xlsx'), 'contoh.xlsx', ImportSource::Sample);
    }

    private function fmt(float $value): string
    {
        return number_format($value, 4, '.', '');
    }

    public function test_every_activity_fte_matches_the_expected_values(): void
    {
        $this->assertCount(60, $this->expected['activities']);

        foreach ($this->expected['activities'] as $code => $fte) {
            $this->assertSame($fte, $this->fmt(Activity::where('activity_code', $code)->value('fte')), $code);
        }
    }

    public function test_employee_department_and_total_fte_match_the_expected_values(): void
    {
        $activities = Activity::with('employee.department')->get();

        foreach ($this->expected['employees'] as $code => $fte) {
            $this->assertSame($fte, $this->fmt($activities->where('employee.employee_code', $code)->sum('fte')), $code);
        }
        foreach ($this->expected['departments'] as $name => $fte) {
            $this->assertSame($fte, $this->fmt($activities->where('employee.department.name', $name)->sum('fte')), $name);
        }
        $this->assertSame($this->expected['total'], $this->fmt($activities->sum('fte')));
    }
}
