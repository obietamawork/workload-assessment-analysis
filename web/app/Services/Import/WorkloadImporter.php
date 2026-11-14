<?php

namespace App\Services\Import;

use App\Enums\AuditEvent;
use App\Enums\ImportMode;
use App\Enums\ImportSource;
use App\Enums\ImportStatus;
use App\Exceptions\InvalidSpreadsheetException;
use App\Models\Activity;
use App\Models\ActivityAnalysis;
use App\Models\ActivityGroup;
use App\Models\Conclusion;
use App\Models\Department;
use App\Models\Employee;
use App\Models\ImportBatch;
use App\Models\User;
use App\Services\Analysis\AnalysisRunStarter;
use App\Services\AuditLogger;
use App\Services\Workload\FteCalculator;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Reads, validates and stores an .xlsx file all-or-nothing, and records the
 * outcome as an ImportBatch. A bad file never throws; it becomes a failed batch.
 */
class WorkloadImporter
{
    public function __construct(
        private readonly XlsxReader $reader,
        private readonly WorkloadSheetValidator $validator,
        private readonly FteCalculator $calculator,
        private readonly AuditLogger $auditLogger,
        private readonly AnalysisRunStarter $runStarter,
    ) {}

    /**
     * @param  bool  $confirmed  untuk mode ganti: pengguna sudah mengonfirmasi bahwa data yang ada boleh dihapus.
     *                           Diperiksa ulang di dalam kunci, jadi data yang masuk sesaat sebelumnya tidak ikut
     *                           terhapus tanpa konfirmasi (dipakai dataset contoh).
     */
    public function import(string $path, string $originalName, ImportSource $source, ?User $user = null, ImportMode $mode = ImportMode::Merge, bool $confirmed = true): ImportBatch
    {
        $name = Str::limit(basename($originalName), 255, '');

        try {
            $result = $this->validator->validate($this->reader->read($path));
        } catch (InvalidSpreadsheetException $e) {
            return $this->fail($name, $source, $mode, $user, [$e->getMessage()], []);
        }

        if (! $result->isValid()) {
            return $this->fail($name, $source, $mode, $user, $result->errors, $result->warnings);
        }

        try {
            // Kunci yang sama dengan tombol analisis: selama impor berjalan, analisis tidak bisa dimulai.
            return Cache::lock(AnalysisRunStarter::LOCK, 120)->block(10, fn () => $this->save($name, $source, $mode, $confirmed, $user, $result));
        } catch (LockTimeoutException) {
            return $this->fail($name, $source, $mode, $user, ['Sistem sedang memproses impor atau analisis lain. Coba lagi sebentar lagi.'], $result->warnings);
        }
    }

    private function save(string $name, ImportSource $source, ImportMode $mode, bool $confirmed, ?User $user, SheetValidationResult $result): ImportBatch
    {
        if ($this->runStarter->hasActiveRun()) {
            return $this->fail($name, $source, $mode, $user, ['Analisis AI sedang berjalan. Tunggu sampai selesai, lalu impor lagi.'], $result->warnings);
        }

        if ($mode === ImportMode::Replace && ! $confirmed && Activity::exists()) {
            return $this->fail($name, $source, $mode, $user, ['Data sudah ada. Centang konfirmasi untuk menggantinya dengan dataset contoh.'], $result->warnings);
        }

        if ($mode === ImportMode::Merge) {
            $conflicts = $this->conflictsWithExistingData($result->rows);

            if ($conflicts !== []) {
                return $this->fail($name, $source, $mode, $user, $conflicts, $result->warnings);
            }
        }

        try {
            $batch = DB::transaction(function () use ($name, $source, $mode, $user, $result) {
                if ($mode === ImportMode::Replace) {
                    $this->removeCurrentData();
                }

                $batch = ImportBatch::create([
                    'user_id' => $user?->id,
                    'source' => $source,
                    'mode' => $mode,
                    'original_name' => $name,
                    'status' => ImportStatus::Succeeded,
                    'total_rows' => count($result->rows),
                    'warnings' => $result->warnings,
                ]);

                $batch->fill($this->store($result->rows, $batch))->save();

                return $batch;
            });
        } catch (Throwable $e) {
            // Transaksi sudah dibatalkan, jadi data lama utuh. Detail teknis hanya masuk log aplikasi.
            report($e);

            return $this->fail($name, $source, $mode, $user, ['Impor gagal karena kesalahan sistem. Tidak ada data yang diubah.'], $result->warnings);
        }

        $this->auditLogger->record(AuditEvent::ImportSucceeded, $user, [
            'batch_id' => $batch->id,
            'file' => $name,
            'mode' => $mode->value,
            'created' => $batch->created_count,
            'updated' => $batch->updated_count,
            'unchanged' => $batch->unchanged_count,
        ]);

        return $batch;
    }

    /**
     * Mode gabung: tolak baris yang bentrok dengan data dari impor sebelumnya, supaya tidak ada yang
     * tertimpa diam-diam. activity_id wajib unik di seluruh data (bukan hanya di satu file), dan satu
     * employee_id hanya boleh mewakili satu orang di satu departemen.
     *
     * @param  list<ActivityRow>  $rows
     * @return list<string>
     */
    private function conflictsWithExistingData(array $rows): array
    {
        $activities = Activity::with('employee.department')
            ->whereIn('activity_code', array_map(fn (ActivityRow $row) => $row->activityCode, $rows))
            ->get()->keyBy('activity_code');
        $employees = Employee::with('department')
            ->whereIn('employee_code', array_unique(array_map(fn (ActivityRow $row) => $row->employeeCode, $rows)))
            ->get()->keyBy('employee_code');
        $same = fn (string $a, string $b) => NameKey::of($a) === NameKey::of($b);
        $errors = [];
        $reported = [];

        foreach ($rows as $row) {
            $owner = $activities->get($row->activityCode)?->employee;
            if ($owner !== null && $owner->employee_code !== $row->employeeCode) {
                $errors[] = "Baris {$row->rowNumber}: activity_id {$row->activityCode} sudah dipakai untuk aktivitas "
                    ."{$owner->employee_code} ({$owner->name}, {$owner->department->name}) dari impor sebelumnya. "
                    .'Setiap activity_id harus unik di seluruh data: ganti ID-nya, atau pilih "Ganti semua data".';
            }

            $employee = $employees->get($row->employeeCode);
            if ($employee !== null && ! isset($reported[$row->employeeCode])
                && (! $same($employee->name, $row->employeeName) || ! $same($employee->department->name, $row->department))) {
                $reported[$row->employeeCode] = true;
                $errors[] = "Baris {$row->rowNumber}: employee_id {$row->employeeCode} sudah terdaftar sebagai "
                    ."{$employee->name} ({$employee->department->name}) dari impor sebelumnya, tetapi di file ini tertulis "
                    ."{$row->employeeName} ({$row->department}). Perbaiki datanya, atau pilih \"Ganti semua data\" kalau perubahan ini memang disengaja.";
            }
        }

        return $errors;
    }

    /**
     * Mode ganti: hapus data kerja dan hasil analisisnya. Urutannya mengikuti relasi tabel.
     * Riwayat impor, riwayat analisis, log keamanan, dan cache AI sengaja disimpan.
     */
    private function removeCurrentData(): void
    {
        Conclusion::query()->delete();
        ActivityAnalysis::query()->delete();
        Activity::query()->delete();
        ActivityGroup::query()->delete();
        Employee::query()->delete();
        Department::query()->delete();
    }

    /**
     * @param  list<string>  $errors
     * @param  list<string>  $warnings
     */
    private function fail(string $name, ImportSource $source, ImportMode $mode, ?User $user, array $errors, array $warnings): ImportBatch
    {
        $batch = ImportBatch::create([
            'user_id' => $user?->id,
            'source' => $source,
            'mode' => $mode,
            'original_name' => $name,
            'status' => ImportStatus::Failed,
            'total_rows' => 0,
            'created_count' => 0,
            'updated_count' => 0,
            'unchanged_count' => 0,
            'errors' => $errors,
            'warnings' => $warnings,
        ]);

        $this->auditLogger->record(AuditEvent::ImportFailed, $user, [
            'batch_id' => $batch->id,
            'file' => $name,
            'mode' => $mode->value,
            'error_count' => count($errors),
        ]);

        return $batch;
    }

    /**
     * @param  list<ActivityRow>  $rows
     * @return array{created_count: int, updated_count: int, unchanged_count: int}
     */
    private function store(array $rows, ImportBatch $batch): array
    {
        $counts = ['created_count' => 0, 'updated_count' => 0, 'unchanged_count' => 0];

        // Departemen dicari dengan aturan nama yang sama dengan pengecekan bentrok, jadi "finance" dan
        // "Finance" menjadi satu departemen, bukan dua.
        $departments = Department::all()->keyBy(fn (Department $d) => NameKey::of($d->name))->all();
        $employees = [];

        foreach ($rows as $row) {
            $department = $departments[NameKey::of($row->department)] ??= Department::create(['name' => Str::squish($row->department)]);

            // Karyawan yang sudah ada tidak diubah: pengecekan bentrok sudah memastikan orangnya sama,
            // jadi beda huruf besar/kecil di file baru tidak mengganti nama atau memindahkan departemennya.
            $employees[$row->employeeCode] ??= Employee::firstOrCreate(
                ['employee_code' => $row->employeeCode],
                ['name' => Str::squish($row->employeeName), 'department_id' => $department->id],
            );

            $counts[$this->storeActivity($row, $employees[$row->employeeCode], $batch).'_count']++;
        }

        return $counts;
    }

    /** @return 'created'|'updated'|'unchanged' */
    private function storeActivity(ActivityRow $row, Employee $employee, ImportBatch $batch): string
    {
        $activity = Activity::firstOrNew(['activity_code' => $row->activityCode]);
        $existed = $activity->exists;

        $activity->fill([
            'employee_id' => $employee->id,
            'name' => $row->activityName,
            'description' => $row->description,
            'frequency' => $row->frequency,
            'volume' => $row->volume,
            'duration_minutes' => $row->durationMinutes,
        ]);

        if ($existed && ! $activity->isDirty()) {
            return 'unchanged';
        }

        $annualMinutes = $this->calculator->annualMinutes($row->frequency, $row->volume, $row->durationMinutes);
        $contentHash = Activity::contentHashFor($row->activityName, $row->description);
        $textChanged = $existed && $activity->content_hash !== $contentHash;

        $activity->fill([
            'annual_minutes' => $annualMinutes,
            'fte' => $this->calculator->fte($annualMinutes),
            'content_hash' => $contentHash,
            'last_import_batch_id' => $batch->id,
        ])->save();

        if ($textChanged) {
            // Sifat pekerjaannya berubah, jadi penilaian AI lama tidak berlaku lagi.
            // Kalau hanya volume yang berubah, penilaian tetap dan penghematan ikut FTE baru.
            $activity->analysis()->delete();
        }

        return $existed ? 'updated' : 'created';
    }
}
