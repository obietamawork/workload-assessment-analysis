<?php

namespace Tests\Feature\Analysis;

use App\Enums\AnalysisStatus;
use App\Enums\AutomationLevel;
use App\Enums\ImportSource;
use App\Models\Activity;
use App\Services\Import\WorkloadImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\SheetRows;
use Tests\Support\XlsxBuilder;
use Tests\TestCase;

class AnalysisDataTest extends TestCase
{
    use RefreshDatabase;

    /** @param  list<mixed>  ...$rows */
    private function importRows(array ...$rows): void
    {
        $path = XlsxBuilder::make(SheetRows::sheet(...$rows));

        try {
            app(WorkloadImporter::class)->import($path, 'data.xlsx', ImportSource::Upload);
        } finally {
            @unlink($path);
        }
    }

    private function analyse(Activity $activity, AutomationLevel $level, AnalysisStatus $status = AnalysisStatus::Success): void
    {
        $activity->analysis()->updateOrCreate([], [
            'status' => $status,
            'automation_level' => $level,
            'reason' => 'Input data berulang dengan aturan yang jelas.',
            'recommendation' => 'OCR invoice dan integrasi ke sistem akuntansi.',
        ]);
    }

    public function test_saving_is_fte_times_the_level_rate(): void
    {
        $this->importRows(SheetRows::row()); // ACT-0001: 7 x 10 menit harian = FTE 0.1458
        $activity = Activity::firstOrFail();

        $this->assertNull($activity->estimatedFteSaving(), 'belum dianalisis berarti belum ada penghematan');

        $this->analyse($activity, AutomationLevel::High);
        $this->assertSame('0.1021', number_format($activity->fresh()->estimatedFteSaving(), 4, '.', ''));
        $this->assertEqualsWithDelta(17500 / 120000 * 0.70, $activity->fresh()->estimatedFteSaving(), 1e-12);

        $this->analyse($activity, AutomationLevel::Medium);
        $this->assertEqualsWithDelta(17500 / 120000 * 0.40, $activity->fresh()->estimatedFteSaving(), 1e-12);

        $this->analyse($activity, AutomationLevel::Low);
        $this->assertEqualsWithDelta(17500 / 120000 * 0.10, $activity->fresh()->estimatedFteSaving(), 1e-12);
    }

    public function test_failed_analysis_has_no_saving(): void
    {
        $this->importRows(SheetRows::row());
        $activity = Activity::firstOrFail();
        $this->analyse($activity, AutomationLevel::High, AnalysisStatus::Failed);

        $this->assertNull($activity->fresh()->estimatedFteSaving());
    }

    public function test_changing_the_description_clears_the_old_analysis(): void
    {
        $this->importRows(SheetRows::row());
        $this->analyse(Activity::firstOrFail(), AutomationLevel::High);

        $this->importRows(SheetRows::row(['description' => 'Deskripsi baru: memeriksa invoice satu per satu.']));

        $this->assertNull(Activity::firstOrFail()->analysis, 'teks berubah berarti penilaian lama tidak berlaku');
    }

    public function test_changing_only_the_volume_keeps_the_analysis_and_updates_the_saving(): void
    {
        $this->importRows(SheetRows::row());
        $this->analyse(Activity::firstOrFail(), AutomationLevel::High);

        $this->importRows(SheetRows::row(['volume' => 14]));

        $activity = Activity::firstOrFail();
        $this->assertSame(AutomationLevel::High, $activity->analysis->automation_level);
        $this->assertEqualsWithDelta(35000 / 120000 * 0.70, $activity->estimatedFteSaving(), 1e-12);
    }
}
