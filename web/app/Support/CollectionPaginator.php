<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Membagi daftar yang dihitung di PHP (grup, karyawan, aktivitas yang sudah diurutkan) per halaman.
 * Tautan halaman membawa filter dan urutan yang sedang dipakai.
 */
final class CollectionPaginator
{
    public static function paginate(Collection $items, Request $request): LengthAwarePaginator
    {
        $perPage = self::perPage();
        $page = $request->query('page');
        $page = is_string($page) && ctype_digit($page) ? max(1, (int) $page) : 1;

        return new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );
    }

    public static function perPage(): int
    {
        return max(1, (int) config('workload.lists.per_page', 25));
    }
}
