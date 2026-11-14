<?php

namespace App\Services\Reporting;

use App\Enums\AnalysisStatus;
use App\Models\Activity;

/**
 * Membuat results.json sesuai format yang ditetapkan (lihat README). Angka dihitung program dan dibulatkan
 * 4 desimal di sini; untuk aktivitas yang belum berhasil dianalisis, field hasil AI bernilai null.
 */
class ResultsExporter
{
    public function __construct(private readonly WorkloadReport $report) {}

    /** @return array{activities: list<array<string, mixed>>} */
    public function toArray(): array
    {
        return ['activities' => $this->report->activities()->map(function (Activity $activity) {
            $assessed = $this->report->assessed($activity);

            return [
                'activity_id' => $activity->activity_code,
                'automation_level' => $assessed ? $activity->analysis->automation_level->value : null,
                'reason' => $assessed ? $activity->analysis->reason : null,
                'recommendation' => $assessed ? $activity->analysis->recommendation : null,
                'group_id' => $activity->group?->code,
                'fte' => round($activity->fte, 4),
                'estimated_fte_saving' => $assessed ? round($activity->estimatedFteSaving(), 4) : null,
                'status' => match (true) {
                    $assessed => 'success',
                    $activity->analysis?->status === AnalysisStatus::Failed => 'failed',
                    default => 'pending',
                },
            ];
        })->values()->all()];
    }

    public function toJson(): string
    {
        return json_encode(
            $this->toArray(),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR,
        )."\n";
    }
}
