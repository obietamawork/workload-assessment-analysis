<?php

namespace App\Enums;

enum ImportSource: string
{
    case Upload = 'upload';
    case Sample = 'sample';

    public function label(): string
    {
        return match ($this) {
            self::Upload => 'Unggahan',
            self::Sample => 'Contoh',
        };
    }
}
