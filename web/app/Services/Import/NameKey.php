<?php

namespace App\Services\Import;

use Illuminate\Support\Str;

/**
 * Satu aturan untuk menganggap dua nama "sama": tanpa membedakan huruf besar/kecil dan jumlah spasi.
 * Dipakai di pengecekan dalam satu file, pengecekan terhadap impor sebelumnya, dan saat menyimpan,
 * supaya yang dianggap sama oleh pengecekan juga disimpan sebagai data yang sama.
 */
final class NameKey
{
    public static function of(string $value): string
    {
        return Str::lower(Str::squish($value));
    }
}
