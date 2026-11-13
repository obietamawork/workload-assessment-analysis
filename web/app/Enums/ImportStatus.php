<?php

namespace App\Enums;

enum ImportStatus: string
{
    case Succeeded = 'succeeded';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Succeeded => 'Berhasil',
            self::Failed => 'Gagal',
        };
    }
}
