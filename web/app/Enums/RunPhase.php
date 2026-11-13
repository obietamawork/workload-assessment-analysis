<?php

namespace App\Enums;

/** Tiga tahap dalam satu run analisis. */
enum RunPhase: string
{
    case Grouping = 'grouping';
    case Analysis = 'analysis';
    case Conclusion = 'conclusion';

    public function label(): string
    {
        return match ($this) {
            self::Grouping => 'Mengelompokkan aktivitas serupa',
            self::Analysis => 'Menilai potensi otomasi',
            self::Conclusion => 'Menulis kesimpulan',
        };
    }
}
