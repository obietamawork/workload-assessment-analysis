<x-layouts.app :title="$department->name">
    <a href="{{ route('departments.index') }}" class="text-sm text-muted underline-offset-2 hover:underline">← Semua departemen</a>
    <h1 class="mt-2 text-2xl font-semibold text-ink">Departemen {{ $department->name }}</h1>

    <dl class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-lg border border-line bg-white p-4"><dt class="text-sm text-muted">Karyawan</dt><dd class="mt-1 text-xl font-semibold text-ink">{{ $summary['employee_count'] }}</dd></div>
        <div class="rounded-lg border border-line bg-white p-4"><dt class="text-sm text-muted">Aktivitas</dt><dd class="mt-1 text-xl font-semibold text-ink">{{ $summary['activity_count'] }}</dd></div>
        <div class="rounded-lg border border-line bg-white p-4"><dt class="text-sm text-muted">Total FTE</dt><dd class="mt-1 text-xl font-semibold text-ink">{{ number_format($summary['fte'], 4, '.', '') }}</dd></div>
        <div class="rounded-lg border border-line bg-white p-4"><dt class="text-sm text-muted">Potensi hemat FTE</dt><dd class="mt-1 text-xl font-semibold text-ink">{{ number_format($summary['saving'], 4, '.', '') }} <span class="text-sm font-normal text-muted">({{ number_format($summary['saving_percent'], 1, '.', '') }}%)</span></dd></div>
    </dl>

    <div class="mt-6">
        <x-conclusion :result="$conclusion" :title="'Kesimpulan AI untuk departemen '.$department->name" :fte="$summary['fte']" :saving="$summary['saving']" />
    </div>

    <section class="mt-6 overflow-x-auto rounded-lg border border-line bg-white" aria-labelledby="employees-title">
        <h2 id="employees-title" class="px-5 pt-5 text-lg font-semibold text-ink">Karyawan</h2>
        <table class="mt-3 min-w-full divide-y divide-line text-sm">
            <thead class="bg-paper text-left text-ink-soft">
                <tr>
                    <th scope="col" class="px-4 py-2 font-medium">Karyawan</th>
                    <th scope="col" class="px-4 py-2 text-right font-medium">Aktivitas</th>
                    <th scope="col" class="px-4 py-2 text-right font-medium">Total FTE</th>
                    <th scope="col" class="px-4 py-2 text-right font-medium">Potensi hemat FTE</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($employees as $employee)
                    <tr>
                        <td class="px-4 py-2"><a href="{{ route('employees.show', $employee['code']) }}" class="font-medium text-ink underline-offset-2 hover:underline">{{ $employee['name'] }}</a> <span class="font-mono text-xs text-muted">{{ $employee['code'] }}</span></td>
                        <td class="px-4 py-2 text-right">{{ $employee['activity_count'] }}</td>
                        <td class="px-4 py-2 text-right">{{ number_format($employee['fte'], 4, '.', '') }}</td>
                        <td class="px-4 py-2 text-right">{{ number_format($employee['saving'], 4, '.', '') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <x-activity-table :activities="$activities" title="Aktivitas, dari penghematan terbesar" />
</x-layouts.app>
