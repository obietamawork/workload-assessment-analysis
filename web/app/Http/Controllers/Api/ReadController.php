<?php

namespace App\Http\Controllers\Api;

use App\Enums\ConclusionScope;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\ActivityGroup;
use App\Models\AnalysisRun;
use App\Models\Department;
use App\Models\Employee;
use App\Services\Reporting\ActivityFilter;
use App\Services\Reporting\WorkloadReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoint baca untuk aplikasi Flutter. Tidak ada endpoint yang mengubah data:
 * impor, analisis, dan export hanya lewat website.
 */
class ReadController extends Controller
{
    private const MAX_PER_PAGE = 50;

    public function __construct(
        private readonly WorkloadReport $report,
        private readonly ApiPresenter $present,
    ) {}

    public function dashboard(): JsonResponse
    {
        $run = AnalysisRun::latest('id')->first();

        return response()->json([
            'totals' => $this->present->numbers($this->report->totals()),
            'level_distribution' => $this->report->levelDistribution(),
            'departments' => $this->report->departments()->map(fn (array $d) => ['id' => $d['id'], 'name' => $d['name'], 'employee_count' => $d['employee_count']] + $this->present->numbers($d))->all(),
            'top_groups' => $this->report->groups()->take(5)->map(fn (array $g) => $this->groupSummary($g))->values()->all(),
            'company_conclusion' => $this->present->conclusion($this->report->conclusion('company')),
            'latest_run' => $run === null ? null : [
                'status' => $run->status->value,
                'status_label' => $run->status->label(),
                'finished_at' => $run->finished_at?->toIso8601String(),
                'api_calls' => $run->api_calls,
                'cache_hits' => $run->cache_hits,
            ],
            'model' => config('ai.openrouter.model'),
        ]);
    }

    public function activities(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), self::MAX_PER_PAGE);
        $page = ActivityFilter::apply(Activity::with(['employee.department', 'analysis', 'group'])->orderBy('activity_code'), ActivityFilter::fromRequest($request))
            ->paginate($perPage)
            ->withQueryString();

        return response()->json([
            'data' => collect($page->items())->map(fn (Activity $a) => $this->present->activity($a))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        ]);
    }

    public function activity(Activity $activity): JsonResponse
    {
        $activity->load(['employee.department', 'analysis', 'group']);

        return response()->json($this->present->activity($activity, detail: true));
    }

    public function groups(): JsonResponse
    {
        return response()->json(['data' => $this->report->groups()->map(fn (array $g) => $this->groupSummary($g))->values()->all()]);
    }

    public function groupDetail(ActivityGroup $group): JsonResponse
    {
        $summary = $this->report->groups()->firstWhere('id', $group->id);
        abort_if($summary === null, 404);

        return response()->json($this->groupSummary($summary) + [
            'members' => $this->report->activities()->where('activity_group_id', $group->id)->values()->map(fn (Activity $a) => $this->present->activity($a))->all(),
        ]);
    }

    public function departments(): JsonResponse
    {
        return response()->json(['data' => $this->report->departments()->map(fn (array $d) => [
            'id' => $d['id'],
            'name' => $d['name'],
            'employee_count' => $d['employee_count'],
            'conclusion_status' => $this->report->conclusion(ConclusionScope::Department->key($d['id']))['status'],
        ] + $this->present->numbers($d))->values()->all()]);
    }

    public function department(Department $department): JsonResponse
    {
        $summary = $this->report->departments()->firstWhere('id', $department->id);
        abort_if($summary === null, 404);

        return response()->json([
            'id' => $department->id,
            'name' => $department->name,
            'employee_count' => $summary['employee_count'],
        ] + $this->present->numbers($summary) + [
            'conclusion' => $this->present->conclusion($this->report->conclusion(ConclusionScope::Department->key($department->id))),
            'employees' => $this->report->employees()->where('department_id', $department->id)->map(fn (array $e) => $this->employee($e))->values()->all(),
        ]);
    }

    public function employees(): JsonResponse
    {
        return response()->json(['data' => $this->report->employees()->map(fn (array $e) => $this->employee($e) + [
            'conclusion_status' => $this->report->conclusion(ConclusionScope::Employee->key($e['id']))['status'],
        ])->values()->all()]);
    }

    public function employeeDetail(Employee $employee): JsonResponse
    {
        $summary = $this->report->employees()->firstWhere('id', $employee->id);
        abort_if($summary === null, 404);

        return response()->json($this->employee($summary) + [
            'conclusion' => $this->present->conclusion($this->report->conclusion(ConclusionScope::Employee->key($employee->id))),
            'activities' => $this->report->activities()
                ->where('employee_id', $employee->id)
                ->sortByDesc(fn (Activity $a) => $a->estimatedFteSaving() ?? -1)
                ->values()
                ->map(fn (Activity $a) => $this->present->activity($a))
                ->all(),
        ]);
    }

    /** @param  array<string, mixed>  $group */
    private function groupSummary(array $group): array
    {
        return [
            'code' => $group['code'],
            'name' => $group['name'],
            'description' => $group['description'],
            'department_count' => $group['department_count'],
            'consistent' => $group['consistent'],
        ] + $this->present->numbers($group);
    }

    /** @param  array<string, mixed>  $employee */
    private function employee(array $employee): array
    {
        return [
            'code' => $employee['code'],
            'name' => $employee['name'],
            'department' => ['id' => $employee['department_id'], 'name' => $employee['department']],
        ] + $this->present->numbers($employee);
    }
}
