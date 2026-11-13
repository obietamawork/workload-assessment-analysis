<?php

namespace App\Http\Controllers;

use App\Enums\AuditEvent;
use App\Models\AnalysisRun;
use App\Services\AuditLogger;
use App\Services\Reporting\ExcelReportExporter;
use App\Services\Reporting\PdfReport;
use App\Services\Reporting\ResultsExporter;
use App\Services\Reporting\WorkloadReport;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function index(WorkloadReport $report): View
    {
        return view('export.index', [
            'totals' => $report->totals(),
            'latestRun' => AnalysisRun::latest('id')->first(),
        ]);
    }

    public function results(Request $request, ResultsExporter $exporter): StreamedResponse
    {
        $json = $exporter->toJson();
        // Resep 7.13: salinan disimpan juga di folder storage.
        Storage::disk('local')->put('exports/results.json', $json);
        $this->auditLogger->record(AuditEvent::ExportDownloaded, $request->user(), ['format' => 'results.json']);

        return response()->streamDownload(function () use ($json) {
            echo $json;
        }, 'results.json', ['Content-Type' => 'application/json']);
    }

    public function excel(Request $request, ExcelReportExporter $exporter): StreamedResponse
    {
        $book = $exporter->build();
        $this->auditLogger->record(AuditEvent::ExportDownloaded, $request->user(), ['format' => 'excel']);

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, 'laporan-beban-kerja.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function pdf(Request $request, PdfReport $report): Response
    {
        $response = $report->build()->download('laporan-beban-kerja.pdf');

        // Dicatat setelah PDF benar-benar jadi, supaya unduhan yang gagal tidak tercatat "diunduh".
        $this->auditLogger->record(AuditEvent::ExportDownloaded, $request->user(), ['format' => 'pdf']);

        return $response;
    }
}
