<?php

namespace App\Enums;

/** Status satu kali "Jalankan analisis AI". */
enum RunStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Succeeded = 'succeeded';
    case Partial = 'partial';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Dalam antrean',
            self::Running => 'Sedang berjalan',
            self::Succeeded => 'Selesai',
            self::Partial => 'Selesai sebagian',
            self::Failed => 'Gagal',
        };
    }

    public function isActive(): bool
    {
        return $this === self::Queued || $this === self::Running;
    }
}
