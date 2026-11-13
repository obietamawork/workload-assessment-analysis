<?php

namespace App\Console\Commands;

use App\Services\Reporting\ResultsExporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ExportResults extends Command
{
    protected $signature = 'workload:export-results';

    protected $description = 'Tulis results.json (hasil analisis semua aktivitas) ke storage/app/private/exports/results.json';

    public function handle(ResultsExporter $exporter): int
    {
        $data = $exporter->toArray();
        Storage::disk('local')->put('exports/results.json', $exporter->toJson());

        $this->info('results.json ditulis ke '.Storage::disk('local')->path('exports/results.json').' ('.count($data['activities']).' aktivitas).');

        return self::SUCCESS;
    }
}
