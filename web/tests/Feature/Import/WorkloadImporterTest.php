<?php

namespace Tests\Feature\Import;

use App\Enums\ImportSource;
use App\Enums\ImportStatus;
use App\Models\Activity;
use App\Models\Department;
use App\Models\Employee;
use App\Services\Import\WorkloadImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\SheetRows;
use Tests\Support\XlsxBuilder;
use Tests\TestCase;

class WorkloadImporterTest extends TestCase
{
    use RefreshDatabase;

    private function sample(): string
    {
        return database_path('data/workload_assessment_dataset.xlsx');
    }

    private function import(string $path)
    {
        return app(WorkloadImporter::class)->import($path, basename($path), ImportSource::Upload);
    }

    public function test_imports_the_sample_dataset(): void
    {
        $batch = $this->import($this->sample());

        $this->assertSame(ImportStatus::Succeeded, $batch->status);
        $this->assertSame([60, 60, 0, 0], [$batch->total_rows, $batch->created_count, $batch->updated_count, $batch->unchanged_count]);
        $this->assertSame(4, Department::count());
        $this->assertSame(20, Employee::count());
        $this->assertSame(60, Activity::count());
        $this->assertDatabaseHas('audit_logs', ['event' => 'import.succeeded']);
    }

    public function test_stores_annual_minutes_fte_and_content_hash(): void
    {
        $this->import($this->sample());

        $activity = Activity::where('activity_code', 'ACT-0001')->firstOrFail();
        $this->assertSame(17500, $activity->annual_minutes);
        $this->assertSame('0.1458', number_format($activity->fte, 4, '.', ''));
        $this->assertSame(Activity::contentHashFor($activity->name, $activity->description), $activity->content_hash);
    }

    public function test_content_hash_ignores_letter_case_and_extra_spaces(): void
    {
        $this->assertSame(
            Activity::contentHashFor('Input  Invoice', ' Mengetik   data. '),
            Activity::contentHashFor('input invoice', 'mengetik data.'),
        );
        $this->assertSame(
            Activity::contentHashFor("Input\u{00A0}invoice\u{200B}", "\u{FEFF}mengetik\u{00A0} data."),
            Activity::contentHashFor('input invoice', 'mengetik data.'),
        );
    }

    public function test_reimporting_the_same_file_changes_nothing(): void
    {
        $this->import($this->sample());
        $second = $this->import($this->sample());

        $this->assertSame([0, 0, 60], [$second->created_count, $second->updated_count, $second->unchanged_count]);
        $this->assertSame(60, Activity::count());
    }

    public function test_volume_change_updates_fte_but_not_content_hash(): void
    {
        $this->import(XlsxBuilder::make(SheetRows::sheet(SheetRows::row())));
        $hash = Activity::firstOrFail()->content_hash;

        $batch = $this->import(XlsxBuilder::make(SheetRows::sheet(SheetRows::row(['volume' => 14]))));

        $activity = Activity::firstOrFail();
        $this->assertSame(1, $batch->updated_count);
        $this->assertSame('0.2917', number_format($activity->fte, 4, '.', ''));
        $this->assertSame($hash, $activity->content_hash);
    }

    public function test_description_change_changes_content_hash(): void
    {
        $this->import(XlsxBuilder::make(SheetRows::sheet(SheetRows::row())));
        $hash = Activity::firstOrFail()->content_hash;

        $this->import(XlsxBuilder::make(SheetRows::sheet(SheetRows::row(['description' => 'Deskripsi yang benar-benar baru.']))));

        $this->assertNotSame($hash, Activity::firstOrFail()->content_hash);
    }

    public function test_one_bad_row_saves_nothing_and_records_the_errors(): void
    {
        $batch = $this->import(XlsxBuilder::make(SheetRows::sheet(
            SheetRows::row(),
            SheetRows::row(['activity_id' => 'ACT-0002', 'frequency' => 'harian']),
        )));

        $this->assertSame(ImportStatus::Failed, $batch->status);
        $this->assertSame([0, 0, 0, 0], [$batch->total_rows, $batch->created_count, $batch->updated_count, $batch->unchanged_count]);
        $this->assertSame(['Baris 3: kolom frequency harus daily, weekly, atau monthly (tertulis: "harian").'], $batch->errors);
        $this->assertSame(0, Activity::count());
        $this->assertSame(0, Department::count());
        $this->assertDatabaseHas('audit_logs', ['event' => 'import.failed']);
    }

    public function test_unreadable_file_is_recorded_as_failed(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'rusak').'.xlsx';
        file_put_contents($path, 'bukan excel');

        $batch = $this->import($path);

        $this->assertSame(ImportStatus::Failed, $batch->status);
        $this->assertSame([0, 0, 0, 0], [$batch->total_rows, $batch->created_count, $batch->updated_count, $batch->unchanged_count]);
        $this->assertSame(['File tidak bisa dibaca sebagai Excel .xlsx. Pastikan file disimpan dalam format .xlsx.'], $batch->errors);
    }

    public function test_activities_missing_from_a_new_file_are_kept(): void
    {
        $this->import($this->sample());

        $batch = $this->import(XlsxBuilder::make(SheetRows::sheet(SheetRows::row([
            'activity_name' => 'Input invoice supplier ke sistem akuntansi',
            'description' => 'Mengetik ulang data dari invoice kertas dan PDF kiriman supplier (nomor invoice, tanggal, daftar barang, nilai, pajak) ke sistem akuntansi satu per satu.',
        ]))));

        $this->assertSame(60, Activity::count());
        $this->assertSame(1, $batch->unchanged_count);
    }
}
