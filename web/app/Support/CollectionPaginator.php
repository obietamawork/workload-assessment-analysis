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
        $page = self::requestedPage($request, self::lastPage($items->count()));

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

    public static function lastPage(int $total): int
    {
        return max(1, (int) ceil($total / self::perPage()));
    }

    /**
     * Nomor halaman dari URL, selalu di antara 1 dan halaman terakhir. Isi URL tidak dipercaya:
     * selain angka dianggap halaman 1, dan angka di luar jangkauan (termasuk angka raksasa yang
     * melebihi batas integer) dibulatkan ke halaman terakhir.
     */
    public static function requestedPage(Request $request, int $lastPage): int
    {
        $page = $request->query('page');

        if (! is_string($page) || ! ctype_digit($page)) {
            return 1;
        }

        if (strlen($page) > 9) {
            return $lastPage;
        }

        return min($lastPage, max(1, (int) $page));
    }
}
