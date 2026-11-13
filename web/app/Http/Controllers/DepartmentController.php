<?php

namespace App\Http\Controllers;

use App\Enums\ConclusionScope;
use App\Models\Activity;
use App\Models\Department;
use App\Services\Reporting\WorkloadReport;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(WorkloadReport $report): View
    {
        return view('departments.index', [
            'departments' => $report->departments()->map(fn (array $d) => $d + [
                'conclusion_status' => $report->conclusion(ConclusionScope::Department->key($d['id']))['status'],
            ]),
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
