<?php

namespace App\Services\Workload;

use App\Enums\Frequency;

class FteCalculator
{
    public function __construct(
        private readonly int $minutesPerDay = 480,
        private readonly int $workDaysPerYear = 250,
        private readonly int $workWeeksPerYear = 50,
        private readonly int $monthsPerYear = 12,
    ) {}

    /**
     * Total menit kerja per tahun untuk satu aktivitas.
     */
    public function annualMinutes(Frequency $frequency, int $volume, int $durationMinutes): int
    {
        $occurrencesPerYear = match ($frequency) {
            Frequency::Daily => $this->workDaysPerYear,
            Frequency::Weekly => $this->workWeeksPerYear,
            Frequency::Monthly => $this->monthsPerYear,
        };

        return $occurrencesPerYear * $volume * $durationMinutes;
    }

    public function fte(int $annualMinutes): float
    {
        return $annualMinutes / $this->effectiveMinutesPerYear();
    }

    /**
     * Menit kerja efektif satu orang per tahun (1 FTE).
     */
    public function effectiveMinutesPerYear(): int
    {
        return $this->workDaysPerYear * $this->minutesPerDay;
    }
}
