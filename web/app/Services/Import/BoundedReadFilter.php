<?php

namespace App\Services\Import;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

/** Lets PhpSpreadsheet keep only cells inside rows 1..$maxRow and columns A..$maxColumns. */
final class BoundedReadFilter implements IReadFilter
{
    public function __construct(private readonly int $maxRow, private readonly int $maxColumns) {}

    public function readCell($columnAddress, $row, $worksheetName = ''): bool
    {
        return $row <= $this->maxRow
            && Coordinate::columnIndexFromString($columnAddress) <= $this->maxColumns;
    }
}
