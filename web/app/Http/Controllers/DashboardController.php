<?php

namespace App\Http\Controllers;

use App\Models\AnalysisRun;
use App\Services\Reporting\WorkloadReport;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(WorkloadReport $report): View
    {
        $totals = $report->totals();
        $departments = $report->departments();
        $groups = $report->groups();
        $levels = $report->levelDistribution();

        return view('dashboard', [
            'hasData' => $totals['activity_count'] > 0,
            'totals' => $totals,
            'departments' => $departments,
            'topGroups' => $groups->take(5),
            'groupCount' => $groups->count(),
            'consistentGroupCount' => $groups->where('consistent', true)->count(),
            'levels' => $levels,
            'company' => $report->conclusion('company'),
            'latestRun' => AnalysisRun::latest('id')->first(),
            'model' => config('ai.openrouter.model'),
            // Data grafik dikirim lewat atribut data-* (bukan script inline), jadi CSP tetap ketat.
            'departmentChart' => [
                'labels' => $departments->pluck('name')->all(),
                'decimals' => 4,
                'datasets' => [
                    ['label' => 'Total FTE', 'data' => $departments->map(fn (array $d) => round($d['fte'], 4))->all()],
                    ['label' => 'Potensi hemat FTE', 'data' => $departments->map(fn (array $d) => round($d['saving'], 4))->all()],
                ],
            ],
            'levelChart' => [
                'labels' => ['High', 'Medium', 'Low', 'Belum dinilai'],
                'decimals' => 0,
                'horizontal' => true,
                'datasets' => [
                    ['label' => 'Jumlah aktivitas', 'data' => [$levels['high'], $levels['medium'], $levels['low'], $levels['unassessed']]],
                ],
            ],
        ]);
    }
}
