<?php

namespace App\Http\Controllers;

use App\Enums\AnalysisStatus;
use App\Models\Activity;
use App\Models\ActivityGroup;
use App\Models\Department;
use App\Services\Reporting\ActivityFilter;
use App\Support\CollectionPaginator;
use App\Support\ListSorting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $filters = ActivityFilter::fromRequest($request);

        // Semua hasil filter dimuat (maksimal 2000 baris per impor): total FTE dihitung dari seluruhnya,
        // dan kolom "Hemat FTE" yang dihitung dari tarif level bisa diurutkan tanpa SQL khusus.
        $matching = ActivityFilter::apply(Activity::with(['employee.department', 'analysis', 'group'])->orderBy('activity_code'), $filters)->get();

        $sorting = ListSorting::fromRequest($request, [
            'code' => 'asc', 'name' => 'asc', 'employee' => 'asc', 'fte' => 'desc', 'saving' => 'desc',
        ], 'code');

        $sorted = $sorting->apply($matching, [
            'code' => fn (Activity $a) => $a->activity_code,
            'name' => fn (Activity $a) => $a->name,
            'employee' => fn (Activity $a) => $a->employee->name,
            'fte' => fn (Activity $a) => (float) $a->fte,
            'saving' => fn (Activity $a) => $a->estimatedFteSaving(),
        ]);

        return view('activities.index', [
            'activities' => CollectionPaginator::paginate($sorted, $request),
            'sorting' => $sorting,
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
