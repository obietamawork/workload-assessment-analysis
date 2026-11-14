<?php

namespace App\Http\Controllers;

use App\Models\ActivityGroup;
use App\Services\Reporting\WorkloadReport;
use App\Support\CollectionPaginator;
use App\Support\ListFilter;
use App\Support\ListSorting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GroupController extends Controller
{
    public function index(Request $request, WorkloadReport $report): View
    {
        $all = $report->groups();
        $filters = [
            'q' => ListFilter::text($request, 'q'),
            'level' => ListFilter::option($request, 'level', ['seragam', 'berbeda']),
        ];

        $matching = $all->filter(fn (array $g) => ListFilter::matches($filters['q'], $g['code'], $g['name'], $g['description'])
            && match ($filters['level']) {
                'seragam' => $g['consistent'],
                'berbeda' => ! $g['consistent'],
                default => true,
            });

        $sorting = ListSorting::fromRequest($request, [
            'name' => 'asc', 'activity_count' => 'desc', 'department_count' => 'desc', 'fte' => 'desc', 'saving' => 'desc',
        ], 'saving');

        $sorted = $sorting->apply($matching, [
            'name' => fn (array $g) => $g['name'],
            'activity_count' => fn (array $g) => $g['activity_count'],
            'department_count' => fn (array $g) => $g['department_count'],
            'fte' => fn (array $g) => $g['fte'],
            'saving' => fn (array $g) => $g['saving'],
        ]);

        return view('groups.index', [
            'groups' => CollectionPaginator::paginate($sorted, $request),
            'filters' => $filters,
            'sorting' => $sorting,
            'totalCount' => $all->count(),
            'matchingCount' => $matching->count(),
            'consistentCount' => $matching->where('consistent', true)->count(),
        ]);
    }

    public function show(ActivityGroup $group, WorkloadReport $report): View
    {
        $summary = $report->groups()->firstWhere('id', $group->id);
        abort_if($summary === null, 404);

        return view('groups.show', [
            'group' => $group,
            'summary' => $summary,
            'members' => $report->activities()->where('activity_group_id', $group->id)->values(),
        ]);
    }
}
