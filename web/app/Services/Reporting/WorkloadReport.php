<?php

namespace App\Services\Reporting;

use App\Enums\AnalysisStatus;
use App\Enums\AutomationLevel;
use App\Enums\ConclusionScope;
use App\Models\Activity;
use App\Models\Conclusion;
use App\Services\Analysis\ConclusionFacts;
use Illuminate\Support\Collection;

/**
 * Semua angka rekap untuk website dan export, dihitung program dari data terbaru.
 * Total grup, karyawan, dan departemen tidak disimpan, supaya tidak pernah basi.
 * Dibuat baru setiap permintaan, lalu datanya dimuat sekali dan dipakai ulang.
 */
class WorkloadReport
{
    private ?Collection $activities = null;

    private ?Collection $facts = null;

    private ?Collection $conclusions = null;

    public function __construct(private readonly ConclusionFacts $conclusionFacts) {}

    /** @return Collection<int, Activity> */
    public function activities(): Collection
    {
        return $this->activities ??= Activity::with(['employee.department', 'analysis', 'group'])->orderBy('activity_code')->get();
    }

    /** @return array<string, int|float> */
    public function totals(): array
    {
        $activities = $this->activities();

        return [
            'employee_count' => $activities->pluck('employee_id')->unique()->count(),
            'department_count' => $activities->pluck('employee.department_id')->unique()->count(),
            'group_count' => $activities->pluck('activity_group_id')->filter()->unique()->count(),
        ] + $this->summarise($activities);
    }

    /** @return Collection<int, array<string, mixed>> diurutkan menurut nama */
    public function departments(): Collection
    {
        return $this->activities()
            ->groupBy('employee.department_id')
            ->map(function (Collection $items) {
                $department = $items->first()->employee->department;

                return [
                    'id' => $department->id,
                    'name' => $department->name,
                    'employee_count' => $items->pluck('employee_id')->unique()->count(),
                ] + $this->summarise($items);
            })
            ->sortBy('name')
            ->values();
    }

    /** @return Collection<int, array<string, mixed>> diurutkan menurut kode karyawan */
    public function employees(): Collection
    {
        return $this->activities()
            ->groupBy('employee_id')
            ->map(function (Collection $items) {
                $employee = $items->first()->employee;

                return [
                    'id' => $employee->id,
                    'code' => $employee->employee_code,
                    'name' => $employee->name,
                    'department_id' => $employee->department_id,
                    'department' => $employee->department->name,
                ] + $this->summarise($items);
            })
            ->sortBy('code')
            ->values();
    }

    /** @return Collection<int, array<string, mixed>> diurutkan dari penghematan terbesar */
    public function groups(): Collection
    {
        return $this->activities()
            ->filter(fn (Activity $a) => $a->group !== null)
            ->groupBy('activity_group_id')
            ->map(function (Collection $items) {
                $group = $items->first()->group;
                $levels = $items->filter(fn (Activity $a) => $this->assessed($a))
                    ->map(fn (Activity $a) => $a->analysis->automation_level->value)
                    ->unique();

                return [
                    'id' => $group->id,
                    'code' => $group->code,
                    'name' => $group->name,
                    'description' => $group->description,
                    'department_count' => $items->pluck('employee.department_id')->unique()->count(),
                    // Resep 7.11: grup yang anggotanya mendapat level berbeda diberi tanda.
                    'consistent' => $levels->count() <= 1,
                ] + $this->summarise($items);
            })
            ->sortBy([['saving', 'desc'], ['code', 'asc']])
            ->values();
    }

    /** @return array<string, int> jumlah aktivitas per level, ditambah yang belum berhasil dinilai */
    public function levelDistribution(): array
    {
        return $this->summarise($this->activities())['levels'] + [
            'unassessed' => $this->activities()->reject(fn (Activity $a) => $this->assessed($a))->count(),
        ];
    }

    /**
     * Kesimpulan AI untuk satu lingkup beserta statusnya:
     * fresh = angka masih sama dengan saat ditulis; stale = angka sudah berubah ("perlu diperbarui");
     * waiting = belum semua aktivitas di lingkup ini berhasil dinilai, atau belum ada kesimpulan.
     *
     * @return array{conclusion: ?Conclusion, status: string, priorities: list<array{code: string, label: string, reason: string}>}
     */
    public function conclusion(string $key): array
    {
        $facts = $this->facts()->get($key);
        $conclusion = $this->conclusions()->get($key);

        $status = match (true) {
            $facts === null, ! $facts->complete, $conclusion === null => 'waiting',
            $conclusion->facts_hash !== $facts->hash => 'stale',
            default => 'fresh',
        };

        return [
            'conclusion' => $conclusion,
            'status' => $status,
            'priorities' => $conclusion === null ? [] : $this->priorityItems($conclusion),
        ];
    }

    public function assessed(Activity $activity): bool
    {
        return $activity->analysis?->status === AnalysisStatus::Success && $activity->analysis->automation_level !== null;
    }

    /** @return array<string, mixed> */
    private function summarise(Collection $activities): array
    {
        $fte = (float) $activities->sum('fte');
        $saving = (float) $activities->sum(fn (Activity $a) => $a->estimatedFteSaving() ?? 0.0);
        $levels = [];

        foreach (AutomationLevel::cases() as $level) {
            $levels[$level->value] = $activities->filter(
                fn (Activity $a) => $this->assessed($a) && $a->analysis->automation_level === $level,
            )->count();
        }

        return [
            'activity_count' => $activities->count(),
            'assessed_count' => array_sum($levels),
            'fte' => $fte,
            'saving' => $saving,
            'saving_percent' => $fte > 0 ? $saving / $fte * 100 : 0.0,
            'levels' => $levels,
        ];
    }

    /** @return list<array{code: string, label: string, reason: string}> */
    private function priorityItems(Conclusion $conclusion): array
    {
        $labels = $conclusion->scope_type === ConclusionScope::Company
            ? $this->activities()->filter(fn (Activity $a) => $a->group !== null)->mapWithKeys(fn (Activity $a) => [$a->group->code => $a->group->name])
            : $this->activities()->mapWithKeys(fn (Activity $a) => [$a->activity_code => "{$a->activity_code} {$a->name}"]);

        return array_map(fn (array $priority) => [
            'code' => $priority['code'],
            'label' => $labels[$priority['code']] ?? $priority['code'],
            'reason' => $priority['reason'],
        ], $conclusion->priorities);
    }

    private function facts(): Collection
    {
        return $this->facts ??= collect($this->conclusionFacts->all())->keyBy('key');
    }

    private function conclusions(): Collection
    {
        return $this->conclusions ??= Conclusion::all()->keyBy('scope_key');
    }
}
