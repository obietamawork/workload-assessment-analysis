<?php

namespace App\Services\Import;

use App\Exceptions\InvalidSpreadsheetException;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use Throwable;

/**
 * Turns the first sheet of an .xlsx file into a raw 2D array (header row included).
 * Values are raw: formulas stay as text, empty cells are null.
 */
class XlsxReader
{
    public function __construct(private readonly int $maxRows = 2000) {}

    /**
     * @return list<list<mixed>>
     *
     * @throws InvalidSpreadsheetException
     */
    public function read(string $path): array
    {
        try {
            $reader = new Xlsx;

            if (! $reader->canRead($path)) {
                throw $this->notReadable();
            }

            $sheetInfo = $reader->listWorksheetInfo($path)[0] ?? null;

            if ($sheetInfo === null) {
                throw $this->notReadable();
            }

            // Checked from the sheet metadata, before the cell data is loaded.
            $dataRows = max(0, (int) $sheetInfo['totalRows'] - 1);

            if ($dataRows > $this->maxRows) {
                throw new InvalidSpreadsheetException("File berisi {$dataRows} baris data. Maksimal {$this->maxRows} baris.");
            }

            $reader->setReadDataOnly(true);
            $reader->setLoadSheetsOnly([$sheetInfo['worksheetName']]);

            $spreadsheet = $reader->load($path);
            $rows = $spreadsheet->getSheet(0)->toArray(null, false, false, false);
            $spreadsheet->disconnectWorksheets();
        } catch (InvalidSpreadsheetException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw $this->notReadable($e);
        }

        return $rows;
    }

    private function notReadable(?Throwable $previous = null): InvalidSpreadsheetException
    {
        return new InvalidSpreadsheetException(
            'File tidak bisa dibaca sebagai Excel .xlsx. Pastikan file disimpan dalam format .xlsx.',
            0,
            $previous,
        );
    }
}
