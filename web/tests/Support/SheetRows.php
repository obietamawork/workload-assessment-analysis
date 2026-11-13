<?php

namespace Tests\Support;

use App\Services\Import\WorkloadSheetValidator;

final class SheetRows
{
    /** @return list<string> */
    public static function header(): array
    {
        return WorkloadSheetValidator::REQUIRED_COLUMNS;
    }

    /**
     * One valid data row in header order; override cells by column name.
     *
     * @param  array<string, mixed>  $overrides
     * @return list<mixed>
     */
    public static function row(array $overrides = []): array
    {
        $defaults = [
            'activity_id' => 'ACT-0001',
            'employee_id' => 'EMP-001',
            'employee_name' => 'Fajar',
            'department' => 'Finance',
            'activity_name' => 'Input invoice supplier ke sistem akuntansi',
            'description' => 'Mengetik ulang data invoice ke sistem akuntansi.',
            'frequency' => 'daily',
            'volume' => 7,
            'duration_minutes' => 10,
        ];

        return array_values(array_merge($defaults, $overrides));
    }

    /**
     * @param  list<mixed>  ...$rows
     * @return list<list<mixed>>
     */
    public static function sheet(array ...$rows): array
    {
        return [self::header(), ...$rows];
    }
}
