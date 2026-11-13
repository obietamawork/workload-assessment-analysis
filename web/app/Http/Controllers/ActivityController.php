<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function index(): View
    {
        $activities = Activity::with(['employee.department', 'analysis', 'group'])->orderBy('activity_code')->get();

        return view('activities.index', [
            'activities' => $activities,
            'totalFte' => number_format((float) $activities->sum('fte'), 4, '.', ''),
            'totalSaving' => number_format((float) $activities->sum(fn (Activity $a) => $a->estimatedFteSaving() ?? 0.0), 4, '.', ''),
        ]);
    }
}
