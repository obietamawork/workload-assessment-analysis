<?php

namespace App\Services\Import;

use App\Enums\Frequency;

final readonly class ActivityRow
{
    public function __construct(
        public int $rowNumber,
        public string $activityCode,
        public string $employeeCode,
        public string $employeeName,
        public string $department,
        public string $activityName,
        public string $description,
        public Frequency $frequency,
        public int $volume,
        public int $durationMinutes,
    ) {}
}
