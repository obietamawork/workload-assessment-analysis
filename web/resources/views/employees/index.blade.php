<x-layouts.app title="Karyawan">
    <x-page-header title="Karyawan" description="Beban kerja dan potensi otomasi setiap karyawan. Buka nama karyawan untuk membaca kesimpulan AI-nya." />

    @if ($employees->isEmpty())
        <x-empty-state message="Belum ada data. Impor file Excel terlebih dahulu." :href="route('import.create')" action="Impor Excel" />
    @else
        @php($fmt = fn (float $value) => number_format($value, 4, '.', ''))

        <x-card :title="$employees->count().' karyawan'" flush>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="whitespace-nowrap border-b border-line bg-paper text-left text-xs text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-2.5 font-medium">Karyawan</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Departemen</th>
                            <th scope="col" class="px-4 py-2.5 text-right font-medium">Aktivitas</th>
                            <th scope="col" class="px-4 py-2.5 text-right font-medium">Total FTE</th>
                            <th scope="col" class="px-4 py-2.5 text-right font-medium">Potensi hemat FTE</th>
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
        </x-card>
    @endif
</x-layouts.app>
