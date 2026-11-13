<?php

namespace App\Services\Reporting;

use App\Enums\ConclusionScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfWrapper;

/**
 * Laporan PDF. Pembuat PDF tidak boleh mengambil URL dari luar, menjalankan PHP/JS, atau
 * membaca file di luar folder template. Lampiran aktivitas dibatasi supaya tetap muat di memori.
 */
class PdfReport
{
    public function __construct(private readonly WorkloadReport $report) {}

    public function build(): DomPdfWrapper
    {
        $activities = $this->report->activities();
        $limit = max(1, (int) config('workload.export.pdf_max_activities'));

        return Pdf::loadView('exports.report', [
            'totals' => $this->report->totals(),
            'company' => $this->report->conclusion('company'),
            'departments' => $this->report->departments()->map(fn (array $d) => $d + [
                'conclusion' => $this->report->conclusion(ConclusionScope::Department->key($d['id'])),
            ]),
            'groups' => $this->report->groups(),
            'employees' => $this->report->employees(),
            'activities' => $activities->take($limit)->values(),
            'activityTotal' => $activities->count(),
            'report' => $this->report,
            'model' => config('ai.openrouter.model'),
            'generatedAt' => now(),
        ])
            ->setPaper('a4')
            ->setOption([
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
                'isJavascriptEnabled' => false,
                'chroot' => resource_path('views/exports'),
            ]);
    }
}
