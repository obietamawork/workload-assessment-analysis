<x-layouts.app title="Departemen">
    <x-page-header title="Departemen" description="Beban kerja dan potensi otomasi setiap departemen, beserta status kesimpulan AI-nya." />

    @if ($departments->isEmpty())
        <x-empty-state message="Belum ada data. Impor file Excel terlebih dahulu." :href="route('import.create')" action="Impor Excel" />
    @else
        @php($fmt = fn (float $value) => number_format($value, 4, '.', ''))

        <x-card :title="$departments->count().' departemen'" description="Biru: beban yang tetap dikerjakan orang. Oranye: beban yang berpotensi diotomasi." flush>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="whitespace-nowrap border-b border-line bg-paper text-left text-xs text-muted">
                        <tr>
                            <x-sort-header column="name" label="Departemen" :sorting="$sorting" />
                            <x-sort-header column="employee_count" label="Karyawan" :sorting="$sorting" align="right" />
                            <x-sort-header column="activity_count" label="Aktivitas" :sorting="$sorting" align="right" />
                            <x-sort-header column="fte" label="Total FTE" :sorting="$sorting" align="right" />
                            <x-sort-header column="saving" label="Potensi hemat FTE" :sorting="$sorting" align="right" />
                            <th scope="col" class="px-4 py-2.5 font-medium">Proporsi</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Kesimpulan AI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($departments as $department)
                            <tr>
                                <td class="px-4 py-3"><a href="{{ route('departments.show', $department['id']) }}" class="font-medium text-ink underline-offset-2 hover:underline">{{ $department['name'] }}</a></td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $department['employee_count'] }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $department['activity_count'] }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $fmt($department['fte']) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums"><span class="font-medium">{{ $fmt($department['saving']) }}</span> <span class="text-xs text-muted">({{ number_format($department['saving_percent'], 1, '.', '') }}%)</span></td>
                                <td class="px-4 py-3"><x-split-bar :fte="$department['fte']" :saving="$department['saving']" class="w-32" /></td>
                                <td class="px-4 py-3"><x-conclusion-status :status="$department['conclusion_status']" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    @endif
</x-layouts.app>
