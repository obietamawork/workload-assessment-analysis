<?php

namespace Tests\Feature\Import;

use App\Enums\ImportMode;
use App\Enums\ImportSource;
use App\Enums\ImportStatus;
use App\Enums\RunStatus;
use App\Models\Activity;
use App\Models\ActivityAnalysis;
use App\Models\ActivityGroup;
use App\Models\AiCacheEntry;
use App\Models\AnalysisRun;
use App\Models\AuditLog;
use App\Models\Conclusion;
use App\Models\Department;
use App\Models\Employee;
use App\Models\ImportBatch;
use App\Services\Import\WorkloadImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\Support\FakeOpenRouter;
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

    private function importAs(string $path, ImportMode $mode)
    {
        return app(WorkloadImporter::class)->import($path, basename($path), ImportSource::Upload, null, $mode);
    }

    private function analyseWithFakeAi(): void
    {
        config(['ai.openrouter.api_key' => 'sk-or-v1-kunci-tes', 'ai.simulate_failure_rate' => 0]);
        Http::preventStrayRequests();
        Sleep::fake();
        Http::fake(['openrouter.ai/*' => FakeOpenRouter::smart()]);
        $this->artisan('workload:analyze')->assertSuccessful();
    }

    public function test_activity_id_used_by_another_employee_is_rejected_when_merging(): void
    {
        $this->import(XlsxBuilder::make(SheetRows::sheet(SheetRows::row())));

        // File kedua (misalnya dari departemen lain) memakai ulang ACT-0001 untuk aktivitas orang lain.
        $batch = $this->import(XlsxBuilder::make(SheetRows::sheet(SheetRows::row([
            'employee_id' => 'EMP-002', 'employee_name' => 'Sari', 'department' => 'Sales', 'activity_name' => 'Membalas chat pelanggan',
        ]))));

        $this->assertSame(ImportStatus::Failed, $batch->status);
        $this->assertSame([
            'Baris 2: activity_id ACT-0001 sudah dipakai untuk aktivitas EMP-001 (Fajar, Finance) dari impor sebelumnya. Setiap activity_id harus unik di seluruh data: ganti ID-nya, atau pilih "Ganti semua data".',
        ], $batch->errors);
        $this->assertSame('EMP-001', Activity::with('employee')->sole()->employee->employee_code);
        $this->assertNull(Employee::where('employee_code', 'EMP-002')->first());
    }

    public function test_employee_id_with_a_different_name_or_department_is_rejected_when_merging(): void
    {
        $this->import(XlsxBuilder::make(SheetRows::sheet(SheetRows::row())));

        $batch = $this->import(XlsxBuilder::make(SheetRows::sheet(SheetRows::row([
            'activity_id' => 'ACT-0002', 'employee_name' => 'Budi', 'department' => 'HR',
        ]))));

        $this->assertSame(ImportStatus::Failed, $batch->status);
        $this->assertSame([
            'Baris 2: employee_id EMP-001 sudah terdaftar sebagai Fajar (Finance) dari impor sebelumnya, tetapi di file ini tertulis Budi (HR). Perbaiki datanya, atau pilih "Ganti semua data" kalau perubahan ini memang disengaja.',
        ], $batch->errors);
        $employee = Employee::with('department')->sole();
        $this->assertSame(['Fajar', 'Finance'], [$employee->name, $employee->department->name]);
        $this->assertSame(1, Activity::count());
        $this->assertNull(Department::where('name', 'HR')->first());
    }

    public function test_replacing_removes_old_data_and_results_but_keeps_history_and_ai_cache(): void
    {
        $this->import($this->sample());
        $this->analyseWithFakeAi();
        $cacheEntries = AiCacheEntry::count();
        $this->assertGreaterThan(0, $cacheEntries);
        $this->assertGreaterThan(0, Conclusion::count());

        $batch = $this->importAs(XlsxBuilder::make(SheetRows::sheet(SheetRows::row([
            'activity_id' => 'ACT-0100', 'employee_id' => 'EMP-100', 'employee_name' => 'Dewi', 'department' => 'Legal',
        ]))), ImportMode::Replace);

        $this->assertSame(ImportStatus::Succeeded, $batch->status);
        $this->assertSame(ImportMode::Replace, $batch->mode);
        $this->assertSame([1, 0, 0], [$batch->created_count, $batch->updated_count, $batch->unchanged_count]);
        $this->assertSame(['ACT-0100'], Activity::pluck('activity_code')->all());
        $this->assertSame(['EMP-100'], Employee::pluck('employee_code')->all());
        $this->assertSame(['Legal'], Department::pluck('name')->all());
        $this->assertSame([0, 0, 0], [ActivityAnalysis::count(), ActivityGroup::count(), Conclusion::count()]);
        // Yang tetap disimpan: cache AI (data yang sama tidak dibayar dua kali), riwayat impor, dan riwayat analisis.
        $this->assertSame($cacheEntries, AiCacheEntry::count());
        $this->assertSame(2, ImportBatch::count());
        $this->assertSame(1, AnalysisRun::count());
        $this->assertSame('replace', AuditLog::where('event', 'import.succeeded')->latest('id')->first()->context['mode']);
    }

    public function test_a_failed_replacement_keeps_the_old_data(): void
    {
        $this->import($this->sample());

        $batch = $this->importAs(XlsxBuilder::make(SheetRows::sheet(SheetRows::row(['frequency' => 'harian']))), ImportMode::Replace);

        $this->assertSame(ImportStatus::Failed, $batch->status);
        $this->assertSame(60, Activity::count());
        $this->assertSame(20, Employee::count());
    }

    public function test_import_is_rejected_while_an_analysis_is_running(): void
    {
        $this->import(XlsxBuilder::make(SheetRows::sheet(SheetRows::row())));
        AnalysisRun::create(['status' => RunStatus::Running, 'total_steps' => 5, 'done_steps' => 1, 'api_calls' => 0, 'cache_hits' => 0, 'failed_steps' => 0]);

        $batch = $this->importAs(XlsxBuilder::make(SheetRows::sheet(SheetRows::row(['volume' => 14]))), ImportMode::Replace);

        $this->assertSame(ImportStatus::Failed, $batch->status);
        $this->assertSame(['Analisis AI sedang berjalan. Tunggu sampai selesai, lalu impor lagi.'], $batch->errors);
        $this->assertSame(7, Activity::sole()->volume);
    }

    public function test_case_and_spacing_differences_keep_the_stored_employee_and_department(): void
    {
        $this->import(XlsxBuilder::make(SheetRows::sheet(SheetRows::row())));

        // Cara tulis berbeda dianggap orang dan departemen yang sama: tidak membuat departemen baru,
        // tidak memindahkan karyawan, dan tidak mengganti nama yang sudah tersimpan.
        $batch = $this->import(XlsxBuilder::make(SheetRows::sheet(
            SheetRows::row(['activity_id' => 'ACT-0002', 'employee_name' => 'FAJAR', 'department' => 'finance']),
            SheetRows::row(['activity_id' => 'ACT-0003', 'employee_id' => 'EMP-002', 'employee_name' => 'Sari', 'department' => '  FINANCE ']),
        )));

        $this->assertSame(ImportStatus::Succeeded, $batch->status);
        $this->assertSame(['Finance'], Department::pluck('name')->all());
        $fajar = Employee::with('department')->where('employee_code', 'EMP-001')->sole();
        $this->assertSame(['Fajar', 'Finance'], [$fajar->name, $fajar->department->name]);
        $this->assertSame(2, $fajar->activities()->count());
    }

    public function test_the_same_employee_may_be_written_differently_inside_one_file(): void
    {
        $batch = $this->import(XlsxBuilder::make(SheetRows::sheet(
            SheetRows::row(),
            SheetRows::row(['activity_id' => 'ACT-0002', 'employee_name' => 'fajar', 'department' => 'FINANCE']),
        )));

        $this->assertSame(ImportStatus::Succeeded, $batch->status);
        $this->assertSame([1, 1], [Employee::count(), Department::count()]);
        $this->assertSame('Fajar', Employee::sole()->name);
    }

    public function test_an_unconfirmed_sample_replacement_is_refused_when_data_exists(): void
    {
        $this->import(XlsxBuilder::make(SheetRows::sheet(SheetRows::row(['activity_id' => 'ACT-0500']))));

        // Keputusan diambil di dalam kunci, jadi data yang masuk sesaat sebelumnya tidak ikut terhapus tanpa konfirmasi.
        $batch = app(WorkloadImporter::class)->import($this->sample(), 'contoh.xlsx', ImportSource::Sample, null, ImportMode::Replace, confirmed: false);

        $this->assertSame(ImportStatus::Failed, $batch->status);
        $this->assertSame(['Data sudah ada. Centang konfirmasi untuk menggantinya dengan dataset contoh.'], $batch->errors);
        $this->assertSame(['ACT-0500'], Activity::pluck('activity_code')->all());
    }

    public function test_an_unexpected_error_while_replacing_rolls_back_and_is_reported(): void
    {
        $this->import($this->sample());
        Activity::creating(fn () => throw new \RuntimeException('Disk penuh.'));

        $batch = $this->importAs(XlsxBuilder::make(SheetRows::sheet(SheetRows::row(['activity_id' => 'ACT-0100']))), ImportMode::Replace);

        $this->assertSame(ImportStatus::Failed, $batch->status);
        $this->assertSame(['Impor gagal karena kesalahan sistem. Tidak ada data yang diubah.'], $batch->errors);
        $this->assertSame([60, 20, 4], [Activity::count(), Employee::count(), Department::count()]);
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
