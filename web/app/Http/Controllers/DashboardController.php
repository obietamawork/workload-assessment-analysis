<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Department;
use App\Models\Employee;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $activityCount = Activity::count();

        return view('dashboard', [
            'hasData' => $activityCount > 0,
            'activityCount' => $activityCount,
            'employeeCount' => Employee::count(),
            'departmentCount' => Department::count(),
            'totalFte' => number_format((float) Activity::sum('fte'), 4, '.', ''),
        ]);
    }
}
