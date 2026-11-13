<?php

namespace App\Services\Reporting;

use App\Enums\ConclusionScope;
use App\Models\Activity;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Laporan Excel dengan sheet Aktivitas, Grup, Karyawan, dan Departemen.
 *
 * Aman dari formula injection: semua teks ditulis sebagai tipe teks, dan teks yang diawali
 * =, +, -, @, tab, atau enter diberi tanda "quote prefix" supaya Excel tidak pernah
 * menjalankannya sebagai rumus, bahkan setelah selnya diedit.
 */
class ExcelReportExporter
{
    private const RISKY_FIRST_CHARACTERS = ['=', '+', '-', '@', "\t", "\r"];

    public function __construct(private readonly WorkloadReport $report) {}

    public function build(): Spreadsheet
    {
        $book = new Spreadsheet;

        $this->fill($book->getActiveSheet(), 'Aktivitas', [
            'Kode', 'Karyawan', 'Kode karyawan', 'Departemen', 'Aktivitas', 'Deskripsi', 'Frekuensi', 'Volume',
            'Durasi (menit)', 'Menit per tahun', 'FTE', 'Kode grup', 'Nama grup', 'Level', 'Alasan', 'Rekomendasi',
            'Hemat FTE', 'Status AI',
        ], $this->report->activities()->map(fn (Activity $a) => [
            $a->activity_code, $a->employee->name, $a->employee->employee_code, $a->employee->department->name,
            $a->name, $a->description, $a->frequency->label(), $a->volume, $a->duration_minutes, $a->annual_minutes,
            $a->fte, $a->group?->code, $a->group?->name,
            $this->report->assessed($a) ? $a->analysis->automation_level->label() : null,
            $this->report->assessed($a) ? $a->analysis->reason : null,
            $this->report->assessed($a) ? $a->analysis->recommendation : null,
            $a->estimatedFteSaving(),
            $a->analysis?->status->label() ?? 'Belum dianalisis',
        ]));

        $this->fill($book->createSheet(), 'Grup', [
            'Kode grup', 'Nama grup', 'Deskripsi', 'Jumlah aktivitas', 'Jumlah departemen', 'Level seragam',
            'Total FTE', 'Total hemat FTE', 'Hemat (%)',
        ], $this->report->groups()->map(fn (array $g) => [
            $g['code'], $g['name'], $g['description'], $g['activity_count'], $g['department_count'],
            $g['consistent'] ? 'Ya' : 'Tidak', $g['fte'], $g['saving'], round($g['saving_percent'], 1),
        ]));

        $this->fill($book->createSheet(), 'Karyawan', [
            'Kode', 'Nama', 'Departemen', 'Jumlah aktivitas', 'Total FTE', 'Total hemat FTE', 'Hemat (%)',
            'Status kesimpulan', 'Kesimpulan AI', 'Prioritas otomasi',
        ], $this->report->employees()->map(fn (array $e) => [
            $e['code'], $e['name'], $e['department'], $e['activity_count'], $e['fte'], $e['saving'],
            round($e['saving_percent'], 1), ...$this->conclusionCells(ConclusionScope::Employee->key($e['id'])),
        ]));

        $this->fill($book->createSheet(), 'Departemen', [
            'Departemen', 'Jumlah karyawan', 'Jumlah aktivitas', 'Total FTE', 'Total hemat FTE', 'Hemat (%)',
            'Status kesimpulan', 'Kesimpulan AI', 'Prioritas otomasi',
        ], $this->report->departments()->map(fn (array $d) => [
            $d['name'], $d['employee_count'], $d['activity_count'], $d['fte'], $d['saving'],
            round($d['saving_percent'], 1), ...$this->conclusionCells(ConclusionScope::Department->key($d['id'])),
        ]));

        $book->setActiveSheetIndex(0);

        return $book;
    }

    /** @return array{string, ?string, ?string} */
    private function conclusionCells(string $key): array
    {
        $view = $this->report->conclusion($key);
        $status = match ($view['status']) {
            'fresh' => 'Terbaru',
            'stale' => 'Perlu diperbarui',
            default => 'Menunggu analisis selesai',
        };
        $priorities = collect($view['priorities'])
            ->map(fn (array $p, int $i) => ($i + 1).". {$p['label']} — {$p['reason']}")
            ->implode("\n");

        return [$status, $view['conclusion']?->summary, $priorities === '' ? null : $priorities];
    }

    /**
     * @param  list<string>  $headers
     * @param  iterable<array<int, string|int|float|null>>  $rows
     */
    private function fill(Worksheet $sheet, string $title, array $headers, iterable $rows): void
    {
        $sheet->setTitle($title);

        foreach ($headers as $column => $header) {
            $sheet->setCellValueExplicit([$column + 1, 1], $header, DataType::TYPE_STRING);
        }
        $sheet->getStyle([1, 1, count($headers), 1])->getFont()->setBold(true);
        $sheet->freezePane('A2');

        $row = 2;
        foreach ($rows as $values) {
            foreach (array_values($values) as $column => $value) {
                $this->write($sheet, [$column + 1, $row], $value);
            }
            $row++;
        }

        foreach (range(1, count($headers)) as $column) {
            $sheet->getColumnDimensionByColumn($column)->setAutoSize(true);
        }
    }

    /** @param  array{int, int}  $cell */
    private function write(Worksheet $sheet, array $cell, string|int|float|null $value): void
    {
        if ($value === null) {
            return;
        }

        if (is_int($value) || is_float($value)) {
            $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_NUMERIC);

            if (is_float($value)) {
                $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('0.0000');
            }

            return;
        }

        $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_STRING);

        if ($value !== '' && in_array($value[0], self::RISKY_FIRST_CHARACTERS, true)) {
            $sheet->getStyle($cell)->setQuotePrefix(true);
        }
    }
}
