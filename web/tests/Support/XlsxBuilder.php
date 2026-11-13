<?php

namespace Tests\Support;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class XlsxBuilder
{
    /**
     * Writes a temporary .xlsx file and returns its path. The caller deletes it.
     * Strings starting with "=" become real formulas.
     *
     * @param  list<list<mixed>>  $rows
     */
    public static function make(array $rows, string $sheetName = 'dataset'): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($sheetName);

        foreach ($rows as $r => $row) {
            foreach (array_values($row) as $c => $value) {
                if ($value === null) {
                    continue;
                }

                $isFormula = is_string($value) && str_starts_with($value, '=');
                $sheet->setCellValueExplicit(
                    [$c + 1, $r + 1],
                    $value,
                    $isFormula ? DataType::TYPE_FORMULA : (is_string($value) ? DataType::TYPE_STRING : DataType::TYPE_NUMERIC),
                );
            }
        }

        $path = tempnam(sys_get_temp_dir(), 'xlsx').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return $path;
    }
}
