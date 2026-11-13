<?php

namespace Tests\Unit;

use App\Enums\Frequency;
use App\Services\Import\WorkloadSheetValidator;
use PHPUnit\Framework\TestCase;
use Tests\Support\SheetRows;

class WorkloadSheetValidatorTest extends TestCase
{
    private function validate(array $sheet, int $maxRows = 2000)
    {
        return (new WorkloadSheetValidator($maxRows))->validate($sheet);
    }

    public function test_valid_sheet_produces_typed_rows(): void
    {
        $result = $this->validate(SheetRows::sheet(SheetRows::row()));

        $this->assertTrue($result->isValid());
        $this->assertCount(1, $result->rows);
        $row = $result->rows[0];
        $this->assertSame(2, $row->rowNumber);
        $this->assertSame('ACT-0001', $row->activityCode);
        $this->assertSame(Frequency::Daily, $row->frequency);
        $this->assertSame(7, $row->volume);
        $this->assertSame(10, $row->durationMinutes);
    }

    public function test_headers_match_by_name_ignoring_case_spaces_and_order(): void
    {
        $header = array_reverse(array_map(fn ($h) => '  '.strtoupper($h).' ', SheetRows::header()));
        $row = array_reverse(SheetRows::row());

        $result = $this->validate([$header, $row]);

        $this->assertTrue($result->isValid(), implode(' | ', $result->errors));
        $this->assertSame('ACT-0001', $result->rows[0]->activityCode);
        $this->assertSame(10, $result->rows[0]->durationMinutes);
    }

    public function test_missing_required_columns_are_listed(): void
    {
        $header = array_slice(SheetRows::header(), 0, 7);
        $row = array_slice(SheetRows::row(), 0, 7);

        $result = $this->validate([$header, $row]);

        $this->assertSame(['Kolom wajib tidak ditemukan: volume, duration_minutes.'], $result->errors);
    }

    public function test_extra_columns_produce_a_warning_not_an_error(): void
    {
        $result = $this->validate([
            [...SheetRows::header(), 'catatan'],
            [...SheetRows::row(), 'boleh diabaikan'],
        ]);

        $this->assertTrue($result->isValid());
        $this->assertSame(['Kolom tambahan diabaikan: catatan.'], $result->warnings);
    }

    public function test_blank_and_whitespace_only_rows_are_skipped(): void
    {
        $result = $this->validate(SheetRows::sheet(
            SheetRows::row(),
            array_fill(0, 9, null),
            array_fill(0, 9, '   '),
        ));

        $this->assertTrue($result->isValid());
        $this->assertCount(1, $result->rows);
    }

    public function test_sheet_without_data_rows_is_rejected(): void
    {
        $this->assertSame(['File tidak berisi data aktivitas.'], $this->validate([SheetRows::header()])->errors);
    }

    public function test_required_cells_must_be_filled(): void
    {
        $result = $this->validate(SheetRows::sheet(SheetRows::row(['employee_name' => '  '])));

        $this->assertSame(['Baris 2: kolom employee_name wajib diisi.'], $result->errors);
    }

    public function test_formula_cells_are_rejected_with_cell_reference(): void
    {
        $result = $this->validate(SheetRows::sheet(SheetRows::row(['volume' => '=3+4'])));

        $this->assertSame(['Baris 2: kolom volume (sel H2) berisi rumus. Ganti dengan nilai biasa.'], $result->errors);
    }

    public function test_frequency_is_normalised_and_checked(): void
    {
        $ok = $this->validate(SheetRows::sheet(SheetRows::row(['frequency' => ' Weekly '])));
        $this->assertSame(Frequency::Weekly, $ok->rows[0]->frequency);

        $bad = $this->validate(SheetRows::sheet(SheetRows::row(['frequency' => 'harian'])));
        $this->assertSame(['Baris 2: kolom frequency harus daily, weekly, atau monthly (tertulis: "harian").'], $bad->errors);
    }

    public function test_whole_numbers_are_accepted_from_text_and_decimal_cells(): void
    {
        $result = $this->validate(SheetRows::sheet(SheetRows::row(['volume' => '7', 'duration_minutes' => 10.0])));

        $this->assertTrue($result->isValid());
        $this->assertSame(7, $result->rows[0]->volume);
        $this->assertSame(10, $result->rows[0]->durationMinutes);
    }

    public function test_non_whole_or_non_positive_numbers_are_rejected(): void
    {
        $volumeMessage = 'Baris 2: kolom volume harus berupa angka bulat lebih dari 0, contoh: 7.';
        foreach ([7.5, '7,5', 0, -3, 'tujuh'] as $value) {
            $this->assertSame([$volumeMessage], $this->validate(SheetRows::sheet(SheetRows::row(['volume' => $value])))->errors);
        }

        $this->assertSame(
            ['Baris 2: kolom duration_minutes harus berupa angka bulat lebih dari 0, contoh: 30.'],
            $this->validate(SheetRows::sheet(SheetRows::row(['duration_minutes' => -5])))->errors,
        );
    }

    public function test_numbers_above_the_upper_limit_are_rejected(): void
    {
        $result = $this->validate(SheetRows::sheet(SheetRows::row(['volume' => 100001])));

        $this->assertSame(['Baris 2: kolom volume terlalu besar (maksimal 100000).'], $result->errors);
    }

    public function test_too_long_text_is_rejected(): void
    {
        $result = $this->validate(SheetRows::sheet(SheetRows::row(['description' => str_repeat('a', 1001)])));

        $this->assertSame(['Baris 2: kolom description terlalu panjang (maksimal 1000 karakter).'], $result->errors);
    }

    public function test_duplicate_activity_ids_are_rejected(): void
    {
        $result = $this->validate(SheetRows::sheet(SheetRows::row(), SheetRows::row()));

        $this->assertSame(['Baris 3: activity_id ACT-0001 sudah dipakai di baris 2.'], $result->errors);
    }

    public function test_employee_must_keep_one_name_and_department(): void
    {
        $result = $this->validate(SheetRows::sheet(
            SheetRows::row(),
            SheetRows::row(['activity_id' => 'ACT-0002', 'department' => 'Sales']),
        ));

        $this->assertSame(
            ['Baris 3: employee_id EMP-001 sudah tercatat sebagai Fajar (Finance) di baris 2, tetapi di sini tertulis Fajar (Sales).'],
            $result->errors,
        );
    }

    public function test_all_errors_are_collected_not_just_the_first(): void
    {
        $result = $this->validate(SheetRows::sheet(
            SheetRows::row(['frequency' => 'harian']),
            SheetRows::row(['activity_id' => 'ACT-0002', 'volume' => 0]),
        ));

        $this->assertCount(2, $result->errors);
        $this->assertSame([], $result->rows);
    }

    public function test_too_many_rows_are_rejected(): void
    {
        $rows = array_map(fn ($i) => SheetRows::row(['activity_id' => "ACT-000{$i}"]), range(1, 4));

        $result = $this->validate(SheetRows::sheet(...$rows), maxRows: 3);

        $this->assertSame(['File berisi 4 baris data. Maksimal 3 baris.'], $result->errors);
    }

    public function test_rows_with_only_invisible_whitespace_are_skipped(): void
    {
        $invisible = ["\u{00A0}", "\u{200B}", "\u{FEFF}", "\u{00A0}", "\u{200B}", "\u{FEFF}", "\u{00A0}", "\u{200B}", "\u{FEFF}"];

        $result = $this->validate(SheetRows::sheet(SheetRows::row(), $invisible));

        $this->assertTrue($result->isValid(), implode(' | ', $result->errors));
        $this->assertCount(1, $result->rows);
    }

    public function test_headers_with_invisible_whitespace_still_match(): void
    {
        $header = SheetRows::header();
        $header[0] = "activity_id\u{00A0}";
        $header[1] = "\u{FEFF}employee_id";

        $result = $this->validate([$header, SheetRows::row()]);

        $this->assertTrue($result->isValid(), implode(' | ', $result->errors));
    }

    public function test_frequency_with_invisible_whitespace_is_accepted(): void
    {
        $result = $this->validate(SheetRows::sheet(SheetRows::row(['frequency' => "daily\u{00A0}"])));

        $this->assertTrue($result->isValid(), implode(' | ', $result->errors));
        $this->assertSame(Frequency::Daily, $result->rows[0]->frequency);
    }

    public function test_ids_that_would_break_links_are_rejected(): void
    {
        // ID dipakai di alamat halaman (/activities/ACT-0001); garis miring atau spasi akan merusak link.
        $result = $this->validate(SheetRows::sheet(
            SheetRows::row(['activity_id' => 'ACT/2026/001']),
            SheetRows::row(['activity_id' => 'ACT-0002', 'employee_id' => 'EMP 002', 'employee_name' => 'Fitri']),
        ));

        $this->assertFalse($result->isValid());
        $this->assertStringContainsString('Baris 2: kolom activity_id hanya boleh berisi huruf, angka', implode(' | ', $result->errors));
        $this->assertStringContainsString('Baris 3: kolom employee_id hanya boleh berisi huruf, angka', implode(' | ', $result->errors));
    }

    public function test_ordinary_ids_are_accepted(): void
    {
        $result = $this->validate(SheetRows::sheet(SheetRows::row(['activity_id' => 'FIN_2026.001-A', 'employee_id' => 'EMP-001'])));

        $this->assertTrue($result->isValid(), implode(' | ', $result->errors));
    }
}
