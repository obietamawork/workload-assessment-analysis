<?php

namespace Tests\Unit;

use App\Exceptions\InvalidSpreadsheetException;
use App\Services\Import\WorkloadSheetValidator;
use App\Services\Import\XlsxReader;
use PHPUnit\Framework\TestCase;
use Tests\Support\XlsxBuilder;
use ZipArchive;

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

    public function test_files_that_expand_too_much_are_rejected_before_parsing(): void
    {
        $path = $this->build([['activity_id'], ['A']]);

        $this->expectException(InvalidSpreadsheetException::class);
        $this->expectExceptionMessage('File terlalu besar setelah dibuka. Simpan ulang file hanya dengan data aktivitas.');

        (new XlsxReader(maxUncompressedBytes: 1000))->read($path);
    }

    public function test_columns_beyond_the_limit_are_not_returned(): void
    {
        $path = $this->build([['a', 'b', 'c', 'd', 'e'], [1, 2, 3, 4, 5]]);

        $rows = (new XlsxReader(maxColumns: 3))->read($path);

        $this->assertSame([['a', 'b', 'c'], [1, 2, 3]], $rows);
    }

    public function test_row_limit_holds_even_when_sheet_metadata_understates_rows(): void
    {
        $path = $this->build([['activity_id'], ['A'], ['B'], ['C']]);

        // Make the last <row r="4"> claim to be row 2. Cells keep their own addresses (A4),
        // so listWorksheetInfo() sees 2 rows while load() still finds 4.
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path));
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $tampered = str_replace('<row r="4"', '<row r="2"', $xml);
        $this->assertNotSame($xml, $tampered);
        $zip->addFromString('xl/worksheets/sheet1.xml', $tampered);
        $zip->close();

        $this->expectException(InvalidSpreadsheetException::class);
        $this->expectExceptionMessage('File berisi lebih dari 2 baris data. Maksimal 2 baris.');

        (new XlsxReader(maxRows: 2))->read($path);
    }
}
