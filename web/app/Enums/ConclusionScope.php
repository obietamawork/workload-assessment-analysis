<?php

namespace App\Enums;

/** Lingkup kesimpulan AI. */
enum ConclusionScope: string
{
    case Company = 'company';
    case Department = 'department';
    case Employee = 'employee';

    public function label(): string
    {
        return match ($this) {
            self::Company => 'Perusahaan',
            self::Department => 'Departemen',
            self::Employee => 'Karyawan',
        };
    }

    /** Jumlah maksimal prioritas otomasi yang ditulis AI. */
    public function maxPriorities(): int
    {
        return $this === self::Employee ? 3 : 5;
    }

    public function key(?int $id = null): string
    {
        return $this === self::Company ? 'company' : "{$this->value}:{$id}";
    }
}
