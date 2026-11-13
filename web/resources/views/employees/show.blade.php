<x-layouts.app :title="$employee->name">
    <a href="{{ route('employees.index') }}" class="text-sm text-muted underline-offset-2 hover:underline">← Semua karyawan</a>
    <h1 class="mt-2 text-2xl font-semibold text-ink">{{ $employee->name }} <span class="font-mono text-base font-normal text-muted">{{ $employee->employee_code }}</span></h1>
    <p class="mt-1 text-ink-soft">Departemen <a href="{{ route('departments.show', $employee->department_id) }}" class="underline-offset-2 hover:underline">{{ $employee->department->name }}</a></p>

    <dl class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-3">
        <div class="rounded-lg border border-line bg-white p-4"><dt class="text-sm text-muted">Aktivitas</dt><dd class="mt-1 text-xl font-semibold text-ink">{{ $summary['activity_count'] }}</dd></div>
        <div class="rounded-lg border border-line bg-white p-4"><dt class="text-sm text-muted">Total FTE</dt><dd class="mt-1 text-xl font-semibold text-ink">{{ number_format($summary['fte'], 4, '.', '') }}</dd></div>
        <div class="col-span-2 rounded-lg border border-line bg-white p-4 lg:col-span-1"><dt class="text-sm text-muted">Potensi hemat FTE</dt><dd class="mt-1 text-xl font-semibold text-ink">{{ number_format($summary['saving'], 4, '.', '') }} <span class="text-sm font-normal text-muted">({{ number_format($summary['saving_percent'], 1, '.', '') }}%)</span></dd></div>
    </dl>

    <div class="mt-6">
        <x-conclusion :result="$conclusion" :title="'Kesimpulan AI untuk '.$employee->name" :fte="$summary['fte']" :saving="$summary['saving']" />
    </div>

    <x-activity-table :activities="$activities" title="Aktivitas, dari penghematan terbesar" />
</x-layouts.app>
