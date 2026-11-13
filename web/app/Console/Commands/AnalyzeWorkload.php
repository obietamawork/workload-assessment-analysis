<?php

namespace App\Console\Commands;

use App\Enums\RunStatus;
use App\Exceptions\AnalysisNotStartedException;
use App\Services\Analysis\AnalysisRunner;
use App\Services\Analysis\AnalysisRunStarter;
use Illuminate\Console\Command;

class AnalyzeWorkload extends Command
{
    protected $signature = 'workload:analyze';

    protected $description = 'Jalankan analisis AI (grouping, penilaian, kesimpulan) langsung di terminal, tanpa queue';

    public function handle(AnalysisRunStarter $starter, AnalysisRunner $runner): int
    {
        try {
            $run = $starter->create(null);
        } catch (AnalysisNotStartedException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Menjalankan analisis AI. Ini bisa memakan beberapa menit...');
        $run = $runner->run($run);

        $this->table(
            ['Status', 'Langkah', 'Panggilan API', 'Dari cache', 'Gagal'],
            [[$run->status->label(), "{$run->done_steps}/{$run->total_steps}", $run->api_calls, $run->cache_hits, $run->failed_steps]],
        );

        if ($run->message !== null) {
            $this->line($run->message);
        }

        return $run->status === RunStatus::Failed ? self::FAILURE : self::SUCCESS;
    }
}
