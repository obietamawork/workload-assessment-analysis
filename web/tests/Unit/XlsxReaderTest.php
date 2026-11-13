<?php

namespace Tests\Unit;

use App\Exceptions\InvalidSpreadsheetException;
use App\Services\Import\WorkloadSheetValidator;
use App\Services\Import\XlsxReader;
use PHPUnit\Framework\TestCase;
use Tests\Support\XlsxBuilder;

class XlsxReaderTest extends TestCase
{
    /** @var list<string> */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }
    }

    private function build(array $rows): string
    {
        return $this->files[] = XlsxBuilder::make($rows);
    }

    public function test_reads_raw_values_from_the_first_sheet(): void
    {
        $rows = (new XlsxReader)->read($this->build([['activity_id', 'volume'], ['ACT-0001', 7]]));

        $this->assertSame([['activity_id', 'volume'], ['ACT-0001', 7]], $rows);
    }

    public function test_formulas_are_returned_as_text_not_calculated(): void
    {
        $rows = (new XlsxReader)->read($this->build([['volume'], ['=3+4']]));

        $this->assertSame('=3+4', $rows[1][0]);
    }

    public function test_reads_the_sample_dataset(): void
    {
        $rows = (new XlsxReader)->read(dirname(__DIR__, 2).'/database/data/workload_assessment_dataset.xlsx');

        $this->assertCount(61, $rows);
        $this->assertSame(WorkloadSheetValidator::REQUIRED_COLUMNS, $rows[0]);
        $this->assertSame('ACT-0001', $rows[1][0]);
    }

    public function test_a_file_that_is_not_xlsx_is_rejected(): void
    {
        $path = $this->files[] = tempnam(sys_get_temp_dir(), 'bukan').'.xlsx';
        file_put_contents($path, 'ini bukan file excel');

        $this->expectException(InvalidSpreadsheetException::class);
        $this->expectExceptionMessage('File tidak bisa dibaca sebagai Excel .xlsx. Pastikan file disimpan dalam format .xlsx.');

        (new XlsxReader)->read($path);
    }

    public function test_too_many_rows_are_rejected_before_loading(): void
    {
        $path = $this->build([['activity_id'], ['A'], ['B'], ['C']]);

        $this->expectException(InvalidSpreadsheetException::class);
        $this->expectExceptionMessage('File berisi 3 baris data. Maksimal 2 baris.');

        (new XlsxReader(maxRows: 2))->read($path);
    }
}
