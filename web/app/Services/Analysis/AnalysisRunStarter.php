<?php

namespace App\Services\Analysis;

use App\Enums\AuditEvent;
use App\Enums\RunStatus;
use App\Exceptions\AnalysisNotStartedException;
use App\Jobs\RunAnalysisJob;
use App\Models\Activity;
use App\Models\AnalysisRun;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;

/**
 * Memulai run analisis dengan aman: hanya satu run aktif dalam satu waktu,
 * dan run yang macet (worker mati) dilepas supaya tidak mengunci tombol selamanya.
 */
class AnalysisRunStarter
{
    public const STALE_AFTER_MINUTES = 15;

    /** Kunci bersama: memulai analisis dan mengimpor data tidak boleh terjadi bersamaan. */
    public const LOCK = 'analysis-run:start';

    public function __construct(private readonly AuditLogger $auditLogger) {}

    /** Ada analisis yang masih antre atau berjalan (run yang macet dilepas dulu). */
    public function hasActiveRun(): bool
    {
        $this->releaseStaleRuns();

        return AnalysisRun::whereIn('status', [RunStatus::Queued, RunStatus::Running])->exists();
    }

    /** Membuat run lalu menyerahkannya ke worker queue. */
    public function start(?User $user): AnalysisRun
    {
        $run = $this->create($user);
        RunAnalysisJob::dispatch($run->id);

        return $run;
    }

    /** Membuat run berstatus "dalam antrean" tanpa menjalankannya (dipakai juga oleh perintah CLI). */
    public function create(?User $user): AnalysisRun
    {
        // Kunci mencegah dua klik bersamaan sama-sama lolos pemeriksaan "tidak ada run aktif".
        try {
            $run = $this->createLocked($user);
        } catch (LockTimeoutException) {
            // Kunci dipegang impor yang sedang berjalan (impor besar bisa beberapa detik).
            throw new AnalysisNotStartedException('Sistem sedang memproses impor data. Coba lagi sebentar lagi.');
        }

        $this->auditLogger->record(AuditEvent::AnalysisStarted, $user, ['run_id' => $run->id]);

        return $run;
    }

    private function createLocked(?User $user): AnalysisRun
    {
        return Cache::lock(self::LOCK, 10)->block(5, function () use ($user) {
            if (! Activity::exists()) {
                throw new AnalysisNotStartedException('Belum ada aktivitas. Impor file Excel terlebih dahulu.');
            }

            if ($this->hasActiveRun()) {
                throw new AnalysisNotStartedException('Analisis masih berjalan. Tunggu sampai selesai.');
            }

            return AnalysisRun::create([
                'user_id' => $user?->id,
                'status' => RunStatus::Queued,
                'total_steps' => 0,
                'done_steps' => 0,
                'api_calls' => 0,
                'cache_hits' => 0,
                'failed_steps' => 0,
            ]);
        });
    }

    /** Run aktif yang tidak memberi kabar lebih dari 15 menit dianggap macet. */
    public function releaseStaleRuns(): void
    {
        AnalysisRun::whereIn('status', [RunStatus::Queued, RunStatus::Running])
            ->where('updated_at', '<', now()->subMinutes(self::STALE_AFTER_MINUTES))
            ->update([
                'status' => RunStatus::Failed,
                'phase' => null,
                'finished_at' => now(),
                'message' => 'Analisis dihentikan karena proses latar belakang tidak merespons lebih dari '.self::STALE_AFTER_MINUTES.' menit. Jalankan analisis lagi.',
            ]);
    }
}
