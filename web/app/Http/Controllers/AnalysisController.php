<?php

namespace App\Http\Controllers;

use App\Exceptions\AnalysisNotStartedException;
use App\Models\AnalysisRun;
use App\Services\Analysis\AnalysisRunStarter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AnalysisController extends Controller
{
    public function store(Request $request, AnalysisRunStarter $starter): RedirectResponse
    {
        try {
            $starter->start($request->user());
        } catch (AnalysisNotStartedException $e) {
            return redirect()->route('dashboard')->with('error', $e->getMessage());
        }

        return redirect()->route('dashboard')->with('status', 'Analisis AI dimulai. Kemajuannya diperbarui otomatis di panel Analisis AI.');
    }

    /** Status run terakhir untuk panel progres. Hanya angka dan label; tidak ada data sensitif. */
    public function status(AnalysisRunStarter $starter): JsonResponse
    {
        $starter->releaseStaleRuns();
        $run = AnalysisRun::latest('id')->first();

        if ($run === null) {
            return response()->json(['status' => null, 'active' => false]);
        }

        return response()->json([
            'id' => $run->id,
            'status' => $run->status->value,
            'status_label' => $run->status->label(),
            'active' => $run->status->isActive(),
            'phase_label' => $run->phase?->label(),
            'done_steps' => $run->done_steps,
            'total_steps' => $run->total_steps,
            'percent' => $run->progressPercent(),
            'api_calls' => $run->api_calls,
            'cache_hits' => $run->cache_hits,
            'failed_steps' => $run->failed_steps,
            'message' => $run->message,
        ]);
    }
}
