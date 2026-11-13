<?php

namespace App\Services\Import;

use App\Enums\AuditEvent;
use App\Enums\ImportSource;
use App\Enums\ImportStatus;
use App\Exceptions\InvalidSpreadsheetException;
use App\Models\Activity;
use App\Models\Department;
use App\Models\Employee;
use App\Models\ImportBatch;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Workload\FteCalculator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
    ) {}

    public function import(string $path, string $originalName, ImportSource $source, ?User $user = null): ImportBatch
    {
        $name = Str::limit(basename($originalName), 255, '');

        try {
            $result = $this->validator->validate($this->reader->read($path));
        } catch (InvalidSpreadsheetException $e) {
            return $this->fail($name, $source, $user, [$e->getMessage()], []);
        }

        if (! $result->isValid()) {
            return $this->fail($name, $source, $user, $result->errors, $result->warnings);
        }

        $batch = DB::transaction(function () use ($name, $source, $user, $result) {
            $batch = ImportBatch::create([
                'user_id' => $user?->id,
                'source' => $source,
                'original_name' => $name,
                'status' => ImportStatus::Succeeded,
                'total_rows' => count($result->rows),
                'warnings' => $result->warnings,
            ]);

            $batch->fill($this->store($result->rows, $batch))->save();

            return $batch;
        });

        $this->auditLogger->record(AuditEvent::ImportSucceeded, $user, [
            'batch_id' => $batch->id,
            'file' => $name,
            'created' => $batch->created_count,
            'updated' => $batch->updated_count,
            'unchanged' => $batch->unchanged_count,
        ]);

        return $batch;
    }

    /**
     * @param  list<string>  $errors
     * @param  list<string>  $warnings
     */
    private function fail(string $name, ImportSource $source, ?User $user, array $errors, array $warnings): ImportBatch
    {
        $batch = ImportBatch::create([
            'user_id' => $user?->id,
            'source' => $source,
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
        $departments = [];
        $employees = [];

        foreach ($rows as $row) {
            $departments[$row->department] ??= Department::firstOrCreate(['name' => $row->department]);

            $employees[$row->employeeCode] ??= Employee::updateOrCreate(
                ['employee_code' => $row->employeeCode],
                ['name' => $row->employeeName, 'department_id' => $departments[$row->department]->id],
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
