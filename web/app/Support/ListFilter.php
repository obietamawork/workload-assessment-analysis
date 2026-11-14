<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Isi filter dari URL tidak dipercaya: hanya teks yang diterima (bukan array), dipangkas dan dibatasi
 * panjangnya, dan pilihan yang tidak dikenal diabaikan.
 */
final class ListFilter
{
    public static function text(Request $request, string $key, int $max = 100): string
    {
        $value = $request->query($key);

        return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
    }

    /** @param  list<string>  $allowed */
    public static function option(Request $request, string $key, array $allowed): string
    {
        $value = $request->query($key);

        return is_string($value) && in_array($value, $allowed, true) ? $value : '';
    }

    /** Pencarian teks tanpa membedakan huruf besar/kecil. Kata kunci kosong selalu cocok. */
    public static function matches(string $query, ?string ...$fields): bool
    {
        $fields = array_filter($fields, fn (?string $field) => $field !== null && $field !== '');

        return $query === '' || Str::contains(Str::lower(implode(' ', $fields)), Str::lower($query));
    }
}
