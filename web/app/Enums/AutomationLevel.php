<?php

namespace App\Enums;

/** Level potensi otomasi dari AI. Persentase penghematannya diatur di config/workload.php. */
enum AutomationLevel: string
{
    case High = 'high';
    case Medium = 'medium';
    case Low = 'low';

    public function label(): string
    {
        return match ($this) {
            self::High => 'High',
            self::Medium => 'Medium',
            self::Low => 'Low',
        };
    }

    /** Bagian FTE yang diasumsikan bisa dihemat, misalnya 0.70 untuk high. */
    public function savingRate(): float
    {
        return (float) config("workload.saving_rates.{$this->value}");
    }

    /** Penghematan FTE dihitung program: FTE x persentase level. */
    public function saving(float $fte): float
    {
        return $fte * $this->savingRate();
    }
}
