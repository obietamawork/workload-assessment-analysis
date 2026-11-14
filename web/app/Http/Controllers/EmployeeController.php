<?php

namespace App\Http\Controllers;

use App\Enums\ConclusionScope;
use App\Models\Activity;
use App\Models\Department;
use App\Models\Employee;
use App\Services\Reporting\WorkloadReport;
use App\Support\CollectionPaginator;
use App\Support\ListFilter;
use App\Support\ListSorting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request, WorkloadReport $report): View
    {
        $all = $report->employees()->map(fn (array $e) => $e + [
            'conclusion_status' => $report->conclusion(ConclusionScope::Employee->key($e['id']))['status'],
        ]);
        $department = ListFilter::text($request, 'department', 10);
        $filters = [
            'q' => ListFilter::text($request, 'q'),
            'department' => ctype_digit($department) ? (int) $department : null,
            'status' => ListFilter::option($request, 'status', ['fresh', 'stale', 'waiting']),
        ];

        $matching = $all->filter(fn (array $e) => ListFilter::matches($filters['q'], $e['code'], $e['name'])
            && ($filters['department'] === null || (int) $e['department_id'] === $filters['department'])
            && ($filters['status'] === '' || $e['conclusion_status'] === $filters['status']));

        $sorting = ListSorting::fromRequest($request, [
            'code' => 'asc', 'name' => 'asc', 'department' => 'asc', 'activity_count' => 'desc', 'fte' => 'desc', 'saving' => 'desc',
        ], 'code');

        $sorted = $sorting->apply($matching, [
            'code' => fn (array $e) => $e['code'],
            'name' => fn (array $e) => $e['name'],
            'department' => fn (array $e) => $e['department'],
            'activity_count' => fn (array $e) => $e['activity_count'],
            'fte' => fn (array $e) => $e['fte'],
            'saving' => fn (array $e) => $e['saving'],
        ]);

        return view('employees.index', [
            'employees' => CollectionPaginator::paginate($sorted, $request),
            'filters' => $filters,
            'sorting' => $sorting,
            'departments' => Department::orderBy('name')->get(['id', 'name']),
            'totalCount' => $all->count(),
            'matchingCount' => $matching->count(),
        ]);
    }

    public function show(Employee $employee, WorkloadReport $report): View
    {
        $summary = $report->employees()->firstWhere('id', $employee->id);
        abort_if($summary === null, 404);

        return view('employees.show', [
            'employee' => $employee->load('department'),
            'summary' => $summary,
            'conclusion' => $report->conclusion(ConclusionScope::Employee->key($employee->id)),
            'activities' => $report->activities()
                ->where('employee_id', $employee->id)
                ->sortByDesc(fn (Activity $a) => $a->estimatedFteSaving() ?? -1)
                ->values(),
        ]);
    }
}
