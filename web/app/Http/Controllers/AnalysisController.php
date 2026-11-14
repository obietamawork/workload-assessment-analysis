<?php

namespace App\Http\Controllers;

use App\Exceptions\AnalysisNotStartedException;
use App\Models\ActivityGroup;
use App\Models\AnalysisRun;
use App\Services\Analysis\AnalysisRunStarter;
use App\Services\Reporting\WorkloadReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalysisController extends Controller
{
    /** Halaman Analisis AI: cara kerja, status run terakhir, riwayat, dan tombol untuk menjalankan. */
    public function index(AnalysisRunStarter $starter, WorkloadReport $report): View
    {
        $starter->releaseStaleRuns();
        $runs = AnalysisRun::latest('id')->limit(10)->get();

        return view('analysis.index', [
            'latestRun' => $runs->first(),
            'runs' => $runs,
            'model' => config('ai.openrouter.model'),
            'totals' => $report->totals(),
            'groupCount' => ActivityGroup::count(),
        ]);
    }

    public function store(Request $request, AnalysisRunStarter $starter): RedirectResponse
    {
        // Kembali ke halaman asal tombol. Hanya dua tujuan yang diizinkan, jadi isi formulir
        // tidak bisa dipakai untuk mengarahkan pengguna ke alamat lain.
        $back = $request->input('from') === 'analysis' ? route('analysis.index') : route('dashboard');

        try {
            $starter->start($request->user());
        } catch (AnalysisNotStartedException $e) {
            return redirect()->to($back)->with('error', $e->getMessage());
        }

        return redirect()->to($back)->with('status', 'Analisis AI dimulai. Kemajuannya diperbarui otomatis di panel Analisis AI.');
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
