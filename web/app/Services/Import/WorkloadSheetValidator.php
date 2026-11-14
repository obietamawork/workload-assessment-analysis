<?php

namespace App\Services\Import;

use App\Enums\Frequency;

/**
 * Turns raw spreadsheet rows (index 0 = header) into typed ActivityRows,
 * collecting every problem as a user-facing Indonesian message.
 */
class WorkloadSheetValidator
{
    public const REQUIRED_COLUMNS = [
        'activity_id',
        'employee_id',
        'employee_name',
        'department',
        'activity_name',
        'description',
        'frequency',
        'volume',
        'duration_minutes',
    ];

    private const TEXT_LIMITS = [
        'activity_id' => 50,
        'employee_id' => 50,
        'employee_name' => 100,
        'department' => 100,
        'activity_name' => 255,
        'description' => 1000,
    ];

    private const MAX_NUMBER = 100000;

    private const NUMBER_EXAMPLES = ['volume' => 7, 'duration_minutes' => 30];

    public function __construct(private readonly int $maxRows = 2000) {}

    /**
     * @param  array<int, array<int, mixed>>  $sheetRows
     */
    public function validate(array $sheetRows): SheetValidationResult
    {
        $sheetRows = array_values($sheetRows);
        $header = array_map(fn ($cell) => mb_strtolower($this->text($cell)), $sheetRows[0] ?? []);

        $columns = [];
        foreach ($header as $position => $name) {
            if ($name !== '' && ! isset($columns[$name])) {
                $columns[$name] = $position;
            }
        }

        $missing = array_values(array_diff(self::REQUIRED_COLUMNS, array_keys($columns)));
        if ($missing !== []) {
            return $this->failed(['Kolom wajib tidak ditemukan: '.implode(', ', $missing).'.']);
        }

        $extra = array_values(array_diff(array_keys($columns), self::REQUIRED_COLUMNS));
        $warnings = $extra === [] ? [] : ['Kolom tambahan diabaikan: '.implode(', ', $extra).'.'];

        $dataRows = $this->dataRows($sheetRows, $columns);
        if ($dataRows === []) {
            return $this->failed(['File tidak berisi data aktivitas.'], $warnings);
        }
        if (count($dataRows) > $this->maxRows) {
            return $this->failed(
                ['File berisi '.count($dataRows)." baris data. Maksimal {$this->maxRows} baris."],
                $warnings,
            );
        }

        $errors = [];
        $rows = [];
        $activityRows = [];
        $employees = [];

        foreach ($dataRows as $rowNumber => $cells) {
            $rowErrors = [];
            $row = $this->parseRow($rowNumber, $cells, $columns, $rowErrors);

            if ($row !== null) {
                $this->checkDuplicates($row, $activityRows, $employees, $rowErrors);
            }

            if ($rowErrors === [] && $row !== null) {
                $rows[] = $row;
            }
            array_push($errors, ...$rowErrors);
        }

        if ($errors !== []) {
            return $this->failed($errors, $warnings);
        }

        return new SheetValidationResult($rows, [], $warnings);
    }

    /**
     * Non-blank data rows keyed by their Excel row number.
     *
     * @param  array<int, array<int, mixed>>  $sheetRows
     * @param  array<string, int>  $columns
     * @return array<int, array<int, mixed>>
     */
    private function dataRows(array $sheetRows, array $columns): array
    {
        $dataRows = [];
        foreach (array_slice($sheetRows, 1, null, true) as $index => $cells) {
            $cells = array_values((array) $cells);
            foreach (self::REQUIRED_COLUMNS as $column) {
                if ($this->text($cells[$columns[$column]] ?? null) !== '') {
                    $dataRows[$index + 1] = $cells;
                    break;
                }
            }
        }

        return $dataRows;
    }

    /**
     * @param  array<int, mixed>  $cells
     * @param  array<string, int>  $columns
     * @param  list<string>  $errors
     */
    private function parseRow(int $rowNumber, array $cells, array $columns, array &$errors): ?ActivityRow
    {
        $values = [];
        $valid = true;

        foreach (self::REQUIRED_COLUMNS as $column) {
            $position = $columns[$column];
            $value = $this->text($cells[$position] ?? null);

            if ($value === '') {
                $errors[] = "Baris {$rowNumber}: kolom {$column} wajib diisi.";
                $valid = false;
            } elseif (str_starts_with($value, '=')) {
                $cell = $this->columnLetter($position).$rowNumber;
                $errors[] = "Baris {$rowNumber}: kolom {$column} (sel {$cell}) berisi rumus. Ganti dengan nilai biasa.";
                $valid = false;
            } else {
                $error = $this->cellError($rowNumber, $column, $value);
                if ($error !== null) {
                    $errors[] = $error;
                    $valid = false;
                }
            }

            $values[$column] = $value;
        }

        if (! $valid) {
            return null;
        }

        return new ActivityRow(
            rowNumber: $rowNumber,
            activityCode: $values['activity_id'],
            employeeCode: $values['employee_id'],
            employeeName: $values['employee_name'],
            department: $values['department'],
            activityName: $values['activity_name'],
            description: $values['description'],
            frequency: Frequency::from(mb_strtolower($values['frequency'])),
            volume: (int) $values['volume'],
            durationMinutes: (int) $values['duration_minutes'],
        );
    }

    /**
     * Type- and range-specific check of one non-blank, non-formula cell.
     */
    private function cellError(int $rowNumber, string $column, string $value): ?string
    {
        // ID dipakai di alamat halaman (/activities/ACT-0001); garis miring, spasi, atau
        // karakter lain akan merusak link, jadi hanya karakter aman yang diterima.
        if ($column === 'activity_id' || $column === 'employee_id') {
            if (preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,49}$/', $value)) {
                return null;
            }
            $example = $column === 'activity_id' ? 'ACT-0001' : 'EMP-001';

            return "Baris {$rowNumber}: kolom {$column} hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda minus, "
                ."maksimal 50 karakter (contoh: {$example}).";
        }

        if (isset(self::TEXT_LIMITS[$column])) {
            $max = self::TEXT_LIMITS[$column];

            return mb_strlen($value) > $max
                ? "Baris {$rowNumber}: kolom {$column} terlalu panjang (maksimal {$max} karakter)."
                : null;
        }

        if ($column === 'frequency') {
            if (Frequency::tryFrom(mb_strtolower($value)) !== null) {
                return null;
            }
            $shown = mb_substr($value, 0, 30);

            return "Baris {$rowNumber}: kolom frequency harus daily, weekly, atau monthly (tertulis: \"{$shown}\").";
        }

        // volume and duration_minutes: positive whole numbers, from number or text cells
        if (! preg_match('/^(\d+)(?:\.0+)?$/', $value, $match) || (float) $match[1] < 1) {
            return "Baris {$rowNumber}: kolom {$column} harus berupa angka bulat lebih dari 0, contoh: "
                .self::NUMBER_EXAMPLES[$column].'.';
        }
        if ((float) $match[1] > self::MAX_NUMBER) {
            return "Baris {$rowNumber}: kolom {$column} terlalu besar (maksimal ".self::MAX_NUMBER.').';
        }

        return null;
    }

    /**
     * @param  array<int, int>  $activityRows  activity_id => first row number
     * @param  array<string, array{name: string, department: string, row: int}>  $employees
     * @param  list<string>  $errors
     */
    private function checkDuplicates(ActivityRow $row, array &$activityRows, array &$employees, array &$errors): void
    {
        $n = $row->rowNumber;

        if (isset($activityRows[$row->activityCode])) {
            $errors[] = "Baris {$n}: activity_id {$row->activityCode} sudah dipakai di baris {$activityRows[$row->activityCode]}.";
        } else {
            $activityRows[$row->activityCode] = $n;
        }

        $known = $employees[$row->employeeCode] ?? null;
        if ($known === null) {
            $employees[$row->employeeCode] = ['name' => $row->employeeName, 'department' => $row->department, 'row' => $n];
        } elseif (NameKey::of($known['name']) !== NameKey::of($row->employeeName) || NameKey::of($known['department']) !== NameKey::of($row->department)) {
            $errors[] = "Baris {$n}: employee_id {$row->employeeCode} sudah tercatat sebagai {$known['name']} ({$known['department']}) "
                ."di baris {$known['row']}, tetapi di sini tertulis {$row->employeeName} ({$row->department}).";
        }
    }

    /**
     * Cell value as trimmed text; numbers are cast to string first.
     */
    private function text(mixed $cell): string
    {
        if ($cell === null) {
            return '';
        }
        if (is_float($cell) && is_finite($cell) && floor($cell) === $cell) {
            $cell = sprintf('%.0f', $cell);
        }

        return is_scalar($cell) ? $this->trimInvisible((string) $cell) : '';
    }

    /**
     * Like trim(), but also strips non-breaking spaces and zero-width characters
     * that Excel exports sometimes leave at the edges of a cell.
     */
    private function trimInvisible(string $value): string
    {
        return preg_replace('/^[\s\p{Z}\x{200B}\x{FEFF}]+|[\s\p{Z}\x{200B}\x{FEFF}]+$/u', '', $value) ?? $value;
    }

    private function columnLetter(int $position): string
    {
        $letters = '';
        for ($n = $position + 1; $n > 0; $n = intdiv($n - 1, 26)) {
            $letters = chr(65 + ($n - 1) % 26).$letters;
        }

        return $letters;
    }

    /**
     * @param  list<string>  $errors
     * @param  list<string>  $warnings
     */
    private function failed(array $errors, array $warnings = []): SheetValidationResult
    {
        return new SheetValidationResult([], $errors, $warnings);
    }
}
