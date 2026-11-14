<?php

namespace App\Http\Controllers;

use App\Enums\ConclusionScope;
use App\Models\Activity;
use App\Models\Department;
use App\Services\Reporting\WorkloadReport;
use App\Support\ListSorting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(Request $request, WorkloadReport $report): View
    {
        $sorting = ListSorting::fromRequest($request, [
            'name' => 'asc', 'employee_count' => 'desc', 'activity_count' => 'desc', 'fte' => 'desc', 'saving' => 'desc', 'saving_percent' => 'desc',
        ], 'name');

        $departments = $report->departments()->map(fn (array $d) => $d + [
            'conclusion_status' => $report->conclusion(ConclusionScope::Department->key($d['id']))['status'],
        ]);

        return view('departments.index', [
            'departments' => $sorting->apply($departments, [
                'name' => fn (array $d) => $d['name'],
                'employee_count' => fn (array $d) => $d['employee_count'],
                'activity_count' => fn (array $d) => $d['activity_count'],
                'fte' => fn (array $d) => $d['fte'],
                'saving' => fn (array $d) => $d['saving'],
                'saving_percent' => fn (array $d) => $d['saving_percent'],
            ]),
            'sorting' => $sorting,
        ]);
    }

    public function show(Department $department, WorkloadReport $report): View
    {
        $summary = $report->departments()->firstWhere('id', $department->id);
        abort_if($summary === null, 404);

        return view('departments.show', [
            'department' => $department,
            'summary' => $summary,
            'conclusion' => $report->conclusion(ConclusionScope::Department->key($department->id)),
            'employees' => $report->employees()->where('department_id', $department->id)->values(),
            'activities' => $report->activities()
                ->filter(fn (Activity $a) => $a->employee->department_id === $department->id)
                ->sortByDesc(fn (Activity $a) => $a->estimatedFteSaving() ?? -1)
                ->values(),
        ]);
    }
}
