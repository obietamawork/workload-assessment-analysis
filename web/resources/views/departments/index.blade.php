<x-layouts.app title="Departemen">
    <h1 class="text-2xl font-semibold text-slate-900">Departemen</h1>

    @if ($departments->isEmpty())
        <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
            <p class="text-lg text-slate-700">Belum ada data. Impor file Excel dulu.</p>
            <a href="{{ route('import.create') }}" class="mt-4 inline-block rounded-md bg-slate-900 px-4 py-2 font-medium text-white hover:bg-slate-700">Impor Excel</a>
        </div>
    @else
        <div class="mt-6 overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-100 text-left text-slate-700">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Departemen</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Karyawan</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Aktivitas</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Total FTE</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Potensi hemat FTE</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Hemat (%)</th>
                        <th scope="col" class="px-4 py-3 font-medium">Kesimpulan AI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($departments as $department)
                        <tr>
                            <td class="px-4 py-2"><a href="{{ route('departments.show', $department['id']) }}" class="font-medium text-slate-900 underline-offset-2 hover:underline">{{ $department['name'] }}</a></td>
                            <td class="px-4 py-2 text-right">{{ $department['employee_count'] }}</td>
                            <td class="px-4 py-2 text-right">{{ $department['activity_count'] }}</td>
                            <td class="px-4 py-2 text-right">{{ number_format($department['fte'], 4, '.', '') }}</td>
                            <td class="px-4 py-2 text-right">{{ number_format($department['saving'], 4, '.', '') }}</td>
                            <td class="px-4 py-2 text-right">{{ number_format($department['saving_percent'], 1, '.', '') }}</td>
                            <td class="px-4 py-2">{{ ['fresh' => 'Terbaru', 'stale' => 'Perlu diperbarui', 'waiting' => 'Menunggu analisis'][$department['conclusion_status']] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.app>
