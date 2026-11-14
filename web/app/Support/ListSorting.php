<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Urutan daftar dari URL (?sort=kolom&dir=asc|desc).
 *
 * Isi URL tidak dipercaya: hanya kolom yang terdaftar yang diterima. Kolom atau arah lain diabaikan,
 * dan daftar kembali ke urutan bawaan. Nama kolom tidak pernah diteruskan ke query database.
 */
final class ListSorting
{
    /**
     * @param  array<string, 'asc'|'desc'>  $columns  kolom yang boleh diurutkan beserta arah awalnya
     */
    private function __construct(
        public readonly string $column,
        public readonly string $direction,
        private readonly array $columns,
    ) {}

    /**
     * @param  array<string, 'asc'|'desc'>  $columns  kolom yang boleh diurutkan beserta arah awalnya
     */
    public static function fromRequest(Request $request, array $columns, string $default): self
    {
        $column = $request->query('sort');
        $direction = $request->query('dir');

        if (! is_string($column) || ! array_key_exists($column, $columns)) {
            return new self($default, $columns[$default], $columns);
        }

        return new self($column, in_array($direction, ['asc', 'desc'], true) ? $direction : $columns[$column], $columns);
    }

    public function isSortedBy(string $column): bool
    {
        return $this->column === $column;
    }

    /** Arah saat judul kolom diklik: dibalik kalau kolom itu sedang dipakai, selain itu arah awalnya. */
    public function nextDirection(string $column): string
    {
        if ($this->isSortedBy($column)) {
            return $this->direction === 'asc' ? 'desc' : 'asc';
        }

        return $this->columns[$column];
    }

    /**
     * Mengurutkan koleksi. Nilai kosong (misalnya penghematan aktivitas yang belum dinilai) selalu
     * di bawah, apa pun arahnya. Nilai yang sama tetap di urutan semula, karena sort PHP stabil.
     *
     * @param  array<string, callable(mixed): (string|int|float|null)>  $values  pengambil nilai per kolom
     */
    public function apply(Collection $items, array $values): Collection
    {
        $value = $values[$this->column];
        $descending = $this->direction === 'desc';

        return $items->sort(function ($a, $b) use ($value, $descending): int {
            $x = $value($a);
            $y = $value($b);

            if ($x === null || $y === null) {
                return ($x === null) <=> ($y === null);
            }

            $order = is_string($x) && is_string($y) ? strnatcasecmp($x, $y) : $x <=> $y;

            return $descending ? -$order : $order;
        })->values();
    }
}
