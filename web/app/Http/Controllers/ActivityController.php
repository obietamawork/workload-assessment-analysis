<?php

namespace App\Http\Controllers;

use App\Enums\AnalysisStatus;
use App\Models\Activity;
use App\Models\ActivityGroup;
use App\Models\Department;
use App\Services\Reporting\ActivityFilter;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $filters = ActivityFilter::fromRequest($request);
        $query = ActivityFilter::apply(Activity::with(['employee.department', 'analysis', 'group'])->orderBy('activity_code'), $filters);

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
}
