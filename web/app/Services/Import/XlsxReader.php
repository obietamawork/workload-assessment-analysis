<?php

namespace App\Services\Import;

use App\Exceptions\InvalidSpreadsheetException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use Throwable;
use ZipArchive;

/**
 * Turns the first sheet of an .xlsx file into a raw 2D array (header row included).
 * Values are raw: formulas stay as text, empty cells are null.
 */
class XlsxReader
{
    public function __construct(
        private readonly int $maxRows = 2000,
        private readonly int $maxColumns = 30,
        private readonly int $maxUncompressedBytes = 20_000_000,
    ) {}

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

            $this->assertSmallWhenUnzipped($path);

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
            // One row past the limit, so overflow is detected instead of silently cut off.
            $reader->setReadFilter(new BoundedReadFilter($this->maxRows + 2, $this->maxColumns));
            $reader->setLoadSheetsOnly([$sheetInfo['worksheetName']]);

            $spreadsheet = $reader->load($path);
            $sheet = $spreadsheet->getSheet(0);

            // The metadata above can be understated by a crafted file, so check what was really loaded.
            if ($sheet->getHighestDataRow() - 1 > $this->maxRows) {
                throw new InvalidSpreadsheetException("File berisi lebih dari {$this->maxRows} baris data. Maksimal {$this->maxRows} baris.");
            }

            $lastColumn = Coordinate::stringFromColumnIndex(
                min(Coordinate::columnIndexFromString($sheet->getHighestDataColumn()), $this->maxColumns),
            );
            $rows = $sheet->rangeToArray('A1:'.$lastColumn.$sheet->getHighestDataRow(), null, false, false, false);
            $spreadsheet->disconnectWorksheets();
        } catch (InvalidSpreadsheetException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw $this->notReadable($e);
        }

        return $rows;
    }

    /** Sums entry sizes from the zip directory (nothing is decompressed) to stop zip bombs. */
    private function assertSmallWhenUnzipped(string $path): void
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw $this->notReadable();
        }

        $total = 0;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $total += $zip->statIndex($i)['size'] ?? 0;
        }

        $zip->close();

        if ($total > $this->maxUncompressedBytes) {
            throw new InvalidSpreadsheetException('File terlalu besar setelah dibuka. Simpan ulang file hanya dengan data aktivitas.');
        }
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
