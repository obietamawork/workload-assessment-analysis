<x-layouts.app :title="$department->name">
    <a href="{{ route('departments.index') }}" class="text-sm text-slate-600 underline-offset-2 hover:underline">← Semua departemen</a>
    <h1 class="mt-2 text-2xl font-semibold text-slate-900">Departemen {{ $department->name }}</h1>

    <dl class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4"><dt class="text-sm text-slate-600">Karyawan</dt><dd class="mt-1 text-xl font-semibold text-slate-900">{{ $summary['employee_count'] }}</dd></div>
        <div class="rounded-xl border border-slate-200 bg-white p-4"><dt class="text-sm text-slate-600">Aktivitas</dt><dd class="mt-1 text-xl font-semibold text-slate-900">{{ $summary['activity_count'] }}</dd></div>
        <div class="rounded-xl border border-slate-200 bg-white p-4"><dt class="text-sm text-slate-600">Total FTE</dt><dd class="mt-1 text-xl font-semibold text-slate-900">{{ number_format($summary['fte'], 4, '.', '') }}</dd></div>
        <div class="rounded-xl border border-slate-200 bg-white p-4"><dt class="text-sm text-slate-600">Potensi hemat FTE</dt><dd class="mt-1 text-xl font-semibold text-slate-900">{{ number_format($summary['saving'], 4, '.', '') }} <span class="text-sm font-normal text-slate-600">({{ number_format($summary['saving_percent'], 1, '.', '') }}%)</span></dd></div>
    </dl>

    <div class="mt-6">
        <x-conclusion :result="$conclusion" :title="'Kesimpulan AI untuk departemen '.$department->name" :fte="$summary['fte']" :saving="$summary['saving']" />
    </div>

    <section class="mt-6 overflow-x-auto rounded-xl border border-slate-200 bg-white" aria-labelledby="employees-title">
        <h2 id="employees-title" class="px-5 pt-5 text-lg font-semibold text-slate-900">Karyawan</h2>
        <table class="mt-3 min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-100 text-left text-slate-700">
                <tr>
                    <th scope="col" class="px-4 py-2 font-medium">Karyawan</th>
                    <th scope="col" class="px-4 py-2 text-right font-medium">Aktivitas</th>
                    <th scope="col" class="px-4 py-2 text-right font-medium">Total FTE</th>
                    <th scope="col" class="px-4 py-2 text-right font-medium">Potensi hemat FTE</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($employees as $employee)
                    <tr>
                        <td class="px-4 py-2"><a href="{{ route('employees.show', $employee['code']) }}" class="font-medium text-slate-900 underline-offset-2 hover:underline">{{ $employee['name'] }}</a> <span class="font-mono text-xs text-slate-500">{{ $employee['code'] }}</span></td>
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
