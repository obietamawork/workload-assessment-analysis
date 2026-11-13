<?php

namespace App\Http\Controllers\Api;

use App\Models\Activity;
use App\Services\Reporting\WorkloadReport;

/**
 * Bentuk JSON untuk aplikasi Flutter. Hanya field yang dibutuhkan aplikasi yang keluar,
 * dan semua angka dibulatkan program (FTE 4 desimal, persen 1 desimal).
 */
final class ApiPresenter
{
    public function __construct(private readonly WorkloadReport $report) {}

    /** @return array<string, mixed> */
    public function activity(Activity $activity, bool $detail = false): array
    {
        $assessed = $this->report->assessed($activity);
        $analysis = $activity->analysis;

        $item = [
            'code' => $activity->activity_code,
            'name' => $activity->name,
            'employee' => ['code' => $activity->employee->employee_code, 'name' => $activity->employee->name],
            'department' => ['id' => $activity->employee->department_id, 'name' => $activity->employee->department->name],
            'fte' => round($activity->fte, 4),
            'level' => $assessed ? $analysis->automation_level->value : null,
            'status' => $analysis?->status->value ?? 'pending',
            'saving' => $assessed ? round($activity->estimatedFteSaving(), 4) : null,
            'group' => $activity->group ? ['code' => $activity->group->code, 'name' => $activity->group->name] : null,
        ];

        if (! $detail) {
            return $item;
        }

        return $item + [
            'description' => $activity->description,
            'frequency' => $activity->frequency->value,
            'volume' => $activity->volume,
            'duration_minutes' => $activity->duration_minutes,
            'annual_minutes' => $activity->annual_minutes,
            'reason' => $assessed ? $analysis->reason : null,
            'recommendation' => $assessed ? $analysis->recommendation : null,
            'error' => $analysis?->error,
            'model' => $analysis?->model,
            'prompt_version' => $analysis?->prompt_version,
            'source' => $analysis?->source,
            'analyzed_at' => $analysis?->analyzed_at?->toIso8601String(),
        ];
    }

    /**
     * Ringkasan angka (FTE, penghematan, jumlah) dari array hasil WorkloadReport.
     *
     * @param  array<string, mixed>  $summary
     * @return array<string, mixed>
     */
    public function numbers(array $summary): array
    {
        return array_intersect_key([
            'activity_count' => $summary['activity_count'] ?? null,
            'assessed_count' => $summary['assessed_count'] ?? null,
            'employee_count' => $summary['employee_count'] ?? null,
            'department_count' => $summary['department_count'] ?? null,
            'group_count' => $summary['group_count'] ?? null,
            'fte' => round($summary['fte'], 4),
            'saving' => round($summary['saving'], 4),
            'saving_percent' => round($summary['saving_percent'], 1),
            'levels' => $summary['levels'] ?? null,
        ], array_filter([
            'activity_count' => isset($summary['activity_count']),
            'assessed_count' => isset($summary['assessed_count']),
            'employee_count' => isset($summary['employee_count']),
            'department_count' => isset($summary['department_count']),
            'group_count' => isset($summary['group_count']),
            'fte' => true,
            'saving' => true,
            'saving_percent' => true,
            'levels' => isset($summary['levels']),
        ]));
    }

    /**
     * @param  array{conclusion: ?\App\Models\Conclusion, status: string, priorities: list<array{code: string, label: string, reason: string}>}  $result
     * @return array<string, mixed>
     */
    public function conclusion(array $result): array
    {
        return [
            'status' => $result['status'],
            'summary' => $result['conclusion']?->summary,
            'priorities' => $result['priorities'],
            'generated_at' => $result['conclusion']?->generated_at?->toIso8601String(),
        ];
    }
}
