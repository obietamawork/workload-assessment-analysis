<x-layouts.app title="Grup">
    <h1 class="text-2xl font-semibold text-slate-900">Grup aktivitas serupa</h1>
    <p class="mt-1 text-sm text-slate-600">Aktivitas lintas karyawan dan departemen yang bisa diotomasi dengan solusi yang sama. Diurutkan dari potensi penghematan terbesar.</p>

    @if ($groups->isEmpty())
        <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
            <p class="text-lg text-slate-700">Belum ada grup. Jalankan analisis AI dari dashboard.</p>
            <a href="{{ route('dashboard') }}" class="mt-4 inline-block rounded-md bg-slate-900 px-4 py-2 font-medium text-white hover:bg-slate-700">Ke dashboard</a>
        </div>
    @else
        <p class="mt-4 text-sm text-slate-700">{{ $groups->count() }} grup · {{ $consistentCount }} grup levelnya seragam</p>
        <div class="mt-3 overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-100 text-left text-slate-700">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Grup</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Aktivitas</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Departemen</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Total FTE</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Potensi hemat FTE</th>
                        <th scope="col" class="px-4 py-3 font-medium">Level seragam</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($groups as $group)
                        <tr>
                            <td class="px-4 py-2">
                                <a href="{{ route('groups.show', $group['code']) }}" class="font-medium text-slate-900 underline-offset-2 hover:underline">{{ $group['name'] }}</a>
                                <div class="font-mono text-xs text-slate-500">{{ $group['code'] }}</div>
                            </td>
                            <td class="px-4 py-2 text-right">{{ $group['activity_count'] }}</td>
                            <td class="px-4 py-2 text-right">{{ $group['department_count'] }}</td>
                            <td class="px-4 py-2 text-right">{{ number_format($group['fte'], 4, '.', '') }}</td>
                            <td class="px-4 py-2 text-right">{{ number_format($group['saving'], 4, '.', '') }}</td>
                            <td class="px-4 py-2">{{ $group['consistent'] ? 'Ya' : 'Tidak, cek alasannya' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.app>
