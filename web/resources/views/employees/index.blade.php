<x-layouts.app title="Karyawan">
    <x-page-header title="Karyawan" description="Beban kerja dan potensi otomasi setiap karyawan. Buka nama karyawan untuk membaca kesimpulan AI-nya, dan klik judul kolom untuk mengurutkan." />

    @if ($totalCount === 0)
        <x-empty-state message="Belum ada data. Impor file Excel terlebih dahulu." :href="route('import.create')" action="Impor Excel" />
    @else
        @php($fmt = fn (float $value) => number_format($value, 4, '.', ''))
        @php($field = 'mt-1.5 block w-full rounded-md border border-field bg-white px-3 py-2 text-sm text-ink placeholder:text-muted')

        <x-filter-card :action="route('employees.index')" label="Saring karyawan" :sorting="$sorting">
            <label class="block sm:col-span-2 xl:col-span-6">
                <span class="text-sm font-medium text-ink-soft">Cari</span>
                <input type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" placeholder="Nama atau kode karyawan" class="{{ $field }}">
            </label>
            <label class="block xl:col-span-3">
                <span class="text-sm font-medium text-ink-soft">Departemen</span>
                <select name="department" class="{{ $field }}">
                    <option value="">Semua</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected($filters['department'] === $department->id)>{{ $department->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block xl:col-span-3">
                <span class="text-sm font-medium text-ink-soft">Kesimpulan AI</span>
                <select name="status" class="{{ $field }}">
                    <option value="">Semua</option>
                    <option value="fresh" @selected($filters['status'] === 'fresh')>Terbaru</option>
                    <option value="stale" @selected($filters['status'] === 'stale')>Perlu diperbarui</option>
                    <option value="waiting" @selected($filters['status'] === 'waiting')>Menunggu analisis</option>
                </select>
            </label>
        </x-filter-card>

        <x-card class="mt-6" :title="$matchingCount.' karyawan'" flush>
            @if ($employees->isEmpty())
                <p class="px-5 py-10 text-center text-ink-soft">Tidak ada karyawan yang cocok dengan filter.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="whitespace-nowrap border-b border-line bg-paper text-left text-xs text-muted">
                            <tr>
                                <x-sort-header column="name" label="Karyawan" :sorting="$sorting" />
                                <x-sort-header column="department" label="Departemen" :sorting="$sorting" />
                                <x-sort-header column="activity_count" label="Aktivitas" :sorting="$sorting" align="right" />
                                <x-sort-header column="fte" label="Total FTE" :sorting="$sorting" align="right" />
                                <x-sort-header column="saving" label="Potensi hemat FTE" :sorting="$sorting" align="right" />
                                <th scope="col" class="px-4 py-2.5 font-medium">Kesimpulan AI</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($employees as $employee)
                                <tr>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('employees.show', $employee['code']) }}" class="font-medium text-ink underline-offset-2 hover:underline">{{ $employee['name'] }}</a>
                                        <p class="text-xs text-muted tabular-nums">{{ $employee['code'] }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-ink-soft">{{ $employee['department'] }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $employee['activity_count'] }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $fmt($employee['fte']) }}</td>
                                    <td class="px-4 py-3 text-right font-medium tabular-nums">{{ $fmt($employee['saving']) }}</td>
                                    <td class="px-4 py-3"><x-conclusion-status :status="$employee['conclusion_status']" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($employees->hasPages())
                <x-slot:footer>
                    <x-pagination :paginator="$employees" label="Halaman daftar karyawan" />
                </x-slot:footer>
            @endif
        </x-card>
    @endif
</x-layouts.app>
