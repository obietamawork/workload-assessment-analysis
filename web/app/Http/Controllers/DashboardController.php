<?php

namespace App\Http\Controllers;

use App\Enums\AnalysisStatus;
use App\Models\Activity;
use App\Models\ActivityGroup;
use App\Models\AnalysisRun;
use App\Models\Conclusion;
use App\Models\Department;
use App\Models\Employee;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $activities = Activity::with('analysis')->get();
        $assessed = $activities->filter(fn (Activity $a) => $a->analysis?->status === AnalysisStatus::Success);
        $totalFte = (float) $activities->sum('fte');
        $totalSaving = (float) $assessed->sum(fn (Activity $a) => $a->estimatedFteSaving());

        return view('dashboard', [
            'hasData' => $activities->isNotEmpty(),
            'activityCount' => $activities->count(),
            'employeeCount' => Employee::count(),
            'departmentCount' => Department::count(),
            'totalFte' => number_format($totalFte, 4, '.', ''),
            'totalSaving' => number_format($totalSaving, 4, '.', ''),
            'savingPercent' => $totalFte > 0 ? number_format($totalSaving / $totalFte * 100, 1, '.', '') : '0.0',
            'assessedCount' => $assessed->count(),
            'groupCount' => ActivityGroup::count(),
            'latestRun' => AnalysisRun::latest('id')->first(),
            'model' => config('ai.openrouter.model'),
            'companyConclusion' => Conclusion::where('scope_key', 'company')->first(),
            'groupNames' => ActivityGroup::pluck('name', 'code'),
        ]);
    }
}
