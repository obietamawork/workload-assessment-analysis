<?php

namespace App\Http\Controllers;

use App\Models\ActivityGroup;
use App\Services\Reporting\WorkloadReport;
use Illuminate\View\View;

class GroupController extends Controller
{
    public function index(WorkloadReport $report): View
    {
        $groups = $report->groups();

        return view('groups.index', [
            'groups' => $groups,
            'consistentCount' => $groups->where('consistent', true)->count(),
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
