<?php

namespace App\Jobs;

use App\Enums\RunStatus;
use App\Models\AnalysisRun;
use App\Services\Analysis\AnalysisRunner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** Menjalankan satu run analisis di worker, supaya website tetap bisa dipakai selama proses berjalan. */
class RunAnalysisJob implements ShouldQueue
{
    use Queueable;

    /** Tidak diulang otomatis: tombol "Jalankan analisis AI" mengulang yang gagal, dan cache menjaga biayanya. */
    public int $tries = 1;

    public int $timeout = 3000;

    public function __construct(public readonly int $runId) {}

    public function handle(AnalysisRunner $runner): void
    {
        $run = AnalysisRun::find($this->runId);

        // Run bisa saja sudah dilepas sebagai macet; jangan jalankan ulang yang sudah selesai.
        if ($run === null || ! $run->status->isActive()) {
            return;
        }

        $runner->run($run);
    }

    public function failed(?Throwable $exception): void
    {
        AnalysisRun::whereKey($this->runId)
            ->whereIn('status', [RunStatus::Queued, RunStatus::Running])
            ->update([
                'status' => RunStatus::Failed,
                'phase' => null,
                'finished_at' => now(),
                'message' => 'Proses latar belakang berhenti di tengah analisis. Jalankan analisis lagi; hasil yang sudah selesai akan diambil dari cache.',
            ]);
    }
}
