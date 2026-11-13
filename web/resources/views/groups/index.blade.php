<x-layouts.app title="Grup">
    <x-page-header title="Grup aktivitas serupa" description="Aktivitas lintas karyawan dan departemen yang bisa diotomasi dengan solusi yang sama, diurutkan dari potensi penghematan terbesar." />

    @if ($groups->isEmpty())
        <x-empty-state message="Belum ada grup. Jalankan analisis AI dari dashboard." :href="route('dashboard')" action="Ke dashboard" />
    @else
        @php($fmt = fn (float $value) => number_format($value, 4, '.', ''))

        <x-card :title="$groups->count().' grup'" :description="$consistentCount.' grup mendapat level yang sama untuk semua anggotanya'" flush>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="whitespace-nowrap border-b border-line bg-paper text-left text-xs text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-2.5 font-medium">Grup</th>
                            <th scope="col" class="px-4 py-2.5 text-right font-medium">Aktivitas</th>
                            <th scope="col" class="px-4 py-2.5 text-right font-medium">Departemen</th>
                            <th scope="col" class="px-4 py-2.5 text-right font-medium">Total FTE</th>
                            <th scope="col" class="px-4 py-2.5 text-right font-medium">Potensi hemat FTE</th>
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
                                        <span class="text-xs font-medium text-muted">seragam</span>
                                    @else
                                        <span class="inline-block whitespace-nowrap rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-900">berbeda, cek alasannya</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    @endif
</x-layouts.app>
