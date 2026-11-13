<?php

namespace App\Services\Ai\Validation;

/** Pengecekan teks kecil yang dipakai semua validator jawaban AI. */
final class Text
{
    public static function lengthBetween(mixed $value, int $min, int $max): bool
    {
        if (! is_string($value)) {
            return false;
        }

        $length = mb_strlen(trim($value));

        return $length >= $min && $length <= $max;
    }

    /** Potongan aman untuk ditulis di pesan kesalahan. */
    public static function preview(mixed $value): string
    {
        $text = is_scalar($value) ? (string) $value : (string) json_encode($value);

        return mb_strimwidth($text, 0, 40, '…');
    }
}
