<?php

namespace App\Http\Controllers;

use App\Enums\AnalysisStatus;
use App\Models\Activity;
use App\Models\ActivityGroup;
use App\Models\Department;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityController extends Controller
{
    private const LEVELS = ['high', 'medium', 'low'];

    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $query = Activity::with(['employee.department', 'analysis', 'group'])->orderBy('activity_code');
        $this->applyFilters($query, $filters);

        // Total dihitung dari semua hasil filter, bukan hanya halaman yang sedang tampil.
        $matching = (clone $query)->get();

        return view('activities.index', [
            'activities' => $query->paginate(25)->withQueryString(),
            'filters' => $filters,
            'departments' => Department::orderBy('name')->get(['id', 'name']),
            'groups' => ActivityGroup::orderBy('name')->get(['code', 'name']),
            'statuses' => AnalysisStatus::cases(),
            'matchingCount' => $matching->count(),
            'totalFte' => (float) $matching->sum('fte'),
            'totalSaving' => (float) $matching->sum(fn (Activity $a) => $a->estimatedFteSaving() ?? 0.0),
        ]);
    }

    public function show(Activity $activity): View
    {
        $activity->load(['employee.department', 'analysis', 'group']);

        return view('activities.show', ['activity' => $activity]);
    }

    /**
     * Isi filter dari URL tidak dipercaya: dipotong panjangnya, dan nilai yang tidak dikenal diabaikan.
     *
     * @return array{department: ?int, level: string, status: string, group: string, q: string}
     */
    private function filters(Request $request): array
    {
        $text = function (string $key, int $max) use ($request): string {
            $value = $request->query($key);

            return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
        };

        $department = $text('department', 10);
        $level = $text('level', 10);

        return [
            'department' => ctype_digit($department) ? (int) $department : null,
            'level' => in_array($level, self::LEVELS, true) ? $level : '',
            'status' => AnalysisStatus::tryFrom($text('status', 12))?->value ?? '',
            'group' => $text('group', 50),
            'q' => $text('q', 100),
        ];
    }

    /** @param  array{department: ?int, level: string, status: string, group: string, q: string}  $filters */
    private function applyFilters(Builder $query, array $filters): void
    {
        if ($filters['department'] !== null) {
            $query->whereHas('employee', fn (Builder $q) => $q->where('department_id', $filters['department']));
        }

        if ($filters['level'] !== '') {
            $query->whereHas('analysis', fn (Builder $q) => $q->where('status', AnalysisStatus::Success)->where('automation_level', $filters['level']));
        }

        if ($filters['status'] === AnalysisStatus::Pending->value) {
            $query->where(fn (Builder $q) => $q->whereDoesntHave('analysis')->orWhereHas('analysis', fn (Builder $a) => $a->where('status', AnalysisStatus::Pending)));
        } elseif ($filters['status'] !== '') {
            $query->whereHas('analysis', fn (Builder $q) => $q->where('status', $filters['status']));
        }

        if ($filters['group'] !== '') {
            $query->whereHas('group', fn (Builder $q) => $q->where('code', $filters['group']));
        }

        if ($filters['q'] !== '') {
            $like = '%'.$filters['q'].'%';
            $query->where(fn (Builder $q) => $q->where('activity_code', 'like', $like)
                ->orWhere('name', 'like', $like)
                ->orWhere('description', 'like', $like));
        }
    }
}
