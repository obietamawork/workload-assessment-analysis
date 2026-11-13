<?php

namespace App\Services\Analysis;

use App\Enums\AnalysisStatus;
use App\Enums\AutomationLevel;
use App\Enums\ConclusionScope;
use App\Models\Activity;
use Illuminate\Support\Collection;

/**
 * Menyusun fakta untuk kesimpulan AI. Semua angka dihitung di sini oleh program;
 * AI hanya menulis narasi dan memilih prioritas dari daftar ini.
 * Nama karyawan tidak pernah dimasukkan ke data yang dikirim.
 */
class ConclusionFacts
{
    /** @return list<ScopeFacts> perusahaan, lalu setiap departemen, lalu setiap karyawan */
    public function all(): array
    {
        $activities = Activity::with(['analysis', 'group', 'employee.department'])->orderBy('activity_code')->get();

        if ($activities->isEmpty()) {
            return [];
        }

        $scopes = [$this->company($activities)];

        foreach ($activities->groupBy(fn (Activity $a) => $a->employee->department_id)->sortKeys() as $items) {
            $scopes[] = $this->department($items);
        }

        foreach ($activities->groupBy('employee_id')->sortKeys() as $items) {
            $scopes[] = $this->employee($items);
        }

        return $scopes;
    }

    public function find(string $key): ?ScopeFacts
    {
        foreach ($this->all() as $scope) {
            if ($scope->key === $key) {
                return $scope;
            }
        }

        return null;
    }

    private function company(Collection $activities): ScopeFacts
    {
        $groups = $activities
            ->filter(fn (Activity $a) => $a->group !== null)
            ->groupBy('activity_group_id')
            ->map(fn (Collection $items) => [
                'code' => $items->first()->group->code,
                'name' => $items->first()->group->name,
                'activity_count' => $items->count(),
                'department_count' => $items->pluck('employee.department_id')->unique()->count(),
                'levels' => $this->levelCounts($items),
                'fte' => $this->round($items->sum('fte')),
                'estimated_fte_saving' => $this->round($this->saving($items)),
            ])
            ->sortBy([['estimated_fte_saving', 'desc'], ['code', 'asc']])
            ->values()
            ->all();

        return $this->make(ConclusionScope::Company, null, 'Perusahaan', [
            'scope' => 'perusahaan',
            'department_count' => $activities->pluck('employee.department_id')->unique()->count(),
            'employee_count' => $activities->pluck('employee_id')->unique()->count(),
            'activity_count' => $activities->count(),
        ], $activities, $groups);
    }

    private function department(Collection $activities): ScopeFacts
    {
        $department = $activities->first()->employee->department;

        return $this->make(ConclusionScope::Department, $department->id, $department->name, [
            'scope' => 'departemen',
            'department' => $department->name,
            'employee_count' => $activities->pluck('employee_id')->unique()->count(),
        ], $activities, $this->activityItems($activities));
    }

    private function employee(Collection $activities): ScopeFacts
    {
        $employee = $activities->first()->employee;

        // Sengaja tanpa nama dan kode karyawan: AI tidak perlu tahu siapa orangnya.
        return $this->make(ConclusionScope::Employee, $employee->id, $employee->name, [
            'scope' => 'karyawan',
            'department' => $employee->department->name,
        ], $activities, $this->activityItems($activities));
    }

    /**
     * @param  array<string, mixed>  $header
     * @param  list<array<string, mixed>>  $items
     */
    private function make(ConclusionScope $scope, ?int $id, string $label, array $header, Collection $activities, array $items): ScopeFacts
    {
        $data = $header + [
            'max_priorities' => $scope->maxPriorities(),
            'facts' => [
                'total_fte' => $this->round($activities->sum('fte')),
                'estimated_fte_saving' => $this->round($this->saving($activities)),
                'items' => $items,
            ],
        ];

        $complete = $activities->every(
            fn (Activity $a) => $a->activity_group_id !== null && $a->analysis?->status === AnalysisStatus::Success,
        );

        return new ScopeFacts(
            $scope,
            $id,
            $scope->key($id),
            $label,
            $data,
            array_column($items, 'code'),
            hash('sha256', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)),
            $complete,
        );
    }

    /** @return list<array<string, mixed>> diurutkan dari penghematan terbesar */
    private function activityItems(Collection $activities): array
    {
        return $activities
            ->map(fn (Activity $a) => [
                'code' => $a->activity_code,
                'name' => $a->name,
                'automation_level' => $a->analysis?->automation_level?->value,
                'fte' => $this->round($a->fte),
                'estimated_fte_saving' => $this->round($a->estimatedFteSaving() ?? 0.0),
            ])
            ->sortBy([['estimated_fte_saving', 'desc'], ['code', 'asc']])
            ->values()
            ->all();
    }

    /** @return array<string, int> */
    private function levelCounts(Collection $activities): array
    {
        $counts = [];

        foreach (AutomationLevel::cases() as $level) {
            $counts[$level->value] = $activities->filter(
                fn (Activity $a) => $a->analysis?->status === AnalysisStatus::Success && $a->analysis->automation_level === $level,
            )->count();
        }

        return $counts;
    }

    private function saving(Collection $activities): float
    {
        return (float) $activities->sum(fn (Activity $a) => $a->estimatedFteSaving() ?? 0.0);
    }

    private function round(float $value): float
    {
        return round($value, 4);
    }
}
