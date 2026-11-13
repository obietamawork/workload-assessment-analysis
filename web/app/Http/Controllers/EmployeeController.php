<?php

namespace App\Http\Controllers;

use App\Enums\ConclusionScope;
use App\Models\Activity;
use App\Models\Employee;
use App\Services\Reporting\WorkloadReport;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(WorkloadReport $report): View
    {
        return view('employees.index', [
            'employees' => $report->employees()->map(fn (array $e) => $e + [
                'conclusion_status' => $report->conclusion(ConclusionScope::Employee->key($e['id']))['status'],
            ]),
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
