<x-layouts.app title="Grup">
    <x-page-header title="Grup aktivitas serupa" description="Aktivitas lintas karyawan dan departemen yang bisa diotomasi dengan solusi yang sama. Urutan bawaannya dari potensi penghematan terbesar; klik judul kolom untuk mengubahnya." />

    @if ($totalCount === 0)
        <x-empty-state message="Belum ada grup. Jalankan analisis AI terlebih dahulu." :href="route('analysis.index')" action="Buka Analisis AI" />
    @else
        @php($fmt = fn (float $value) => number_format($value, 4, '.', ''))
        @php($field = 'mt-1.5 block w-full rounded-md border border-field bg-white px-3 py-2 text-sm text-ink placeholder:text-muted')

        <x-filter-card :action="route('groups.index')" label="Saring grup" :sorting="$sorting">
            <label class="block sm:col-span-2 xl:col-span-8">
                <span class="text-sm font-medium text-ink-soft">Cari</span>
                <input type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" placeholder="Nama, kode, atau deskripsi grup" class="{{ $field }}">
            </label>
            <label class="block sm:col-span-2 xl:col-span-4">
                <span class="text-sm font-medium text-ink-soft">Level anggota</span>
                <select name="level" class="{{ $field }}">
                    <option value="">Semua</option>
                    <option value="seragam" @selected($filters['level'] === 'seragam')>Seragam</option>
                    <option value="berbeda" @selected($filters['level'] === 'berbeda')>Berbeda</option>
                </select>
            </label>
        </x-filter-card>

        <x-card class="mt-6" :title="$matchingCount.' grup'" :description="$consistentCount.' grup mendapat level yang sama untuk semua anggotanya'" flush>
            @if ($groups->isEmpty())
                <p class="px-5 py-10 text-center text-ink-soft">Tidak ada grup yang cocok dengan filter.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="whitespace-nowrap border-b border-line bg-paper text-left text-xs text-muted">
                            <tr>
                                <x-sort-header column="name" label="Grup" :sorting="$sorting" />
                                <x-sort-header column="activity_count" label="Aktivitas" :sorting="$sorting" align="right" />
                                <x-sort-header column="department_count" label="Departemen" :sorting="$sorting" align="right" />
                                <x-sort-header column="fte" label="Total FTE" :sorting="$sorting" align="right" />
                                <x-sort-header column="saving" label="Potensi hemat FTE" :sorting="$sorting" align="right" />
                                <th scope="col" class="px-4 py-2.5 font-medium">Level anggota</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($groups as $group)
                                <tr>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('groups.show', $group['code']) }}" class="font-medium text-ink underline-offset-2 hover:underline">{{ $group['name'] }}</a>
                                        <p class="text-xs text-muted">{{ $group['code'] }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $group['activity_count'] }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $group['department_count'] }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $fmt($group['fte']) }}</td>
                                    <td class="px-4 py-3 text-right font-medium tabular-nums">{{ $fmt($group['saving']) }}</td>
                                    <td class="px-4 py-3">
                                        @if ($group['consistent'])
                                            <span class="text-xs font-medium text-muted">Seragam</span>
                                        @else
                                            <span class="inline-block whitespace-nowrap rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-900">Berbeda, cek alasannya</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($groups->hasPages())
                <x-slot:footer>
                    <x-pagination :paginator="$groups" label="Halaman daftar grup" />
                </x-slot:footer>
            @endif
        </x-card>
    @endif
</x-layouts.app>
