<x-layouts.app :title="$employee->name">
    @php($fmt = fn (float $value) => number_format($value, 4, '.', ''))

    <x-page-header :title="$employee->name" :back="route('employees.index')" back-label="Semua karyawan">
        <x-slot:meta>{{ $employee->employee_code }}, departemen <a href="{{ route('departments.show', $employee->department_id) }}" class="font-medium text-ink-soft underline-offset-2 hover:text-ink hover:underline">{{ $employee->department->name }}</a></x-slot:meta>
    </x-page-header>

    <dl class="grid grid-cols-1 gap-6 sm:grid-cols-3">
        <x-stat label="Aktivitas" :value="$summary['activity_count']" hint="Tercatat di file impor" />
        <x-stat label="Total FTE" :value="$fmt($summary['fte'])" hint="Beban kerja tahunan karyawan" />
        <x-stat label="Potensi hemat FTE" :value="$fmt($summary['saving'])" :hint="number_format($summary['saving_percent'], 1, '.', '').'% dari FTE karyawan'" />
    </dl>

    <x-conclusion class="mt-6" :result="$conclusion" :title="'Kesimpulan AI untuk '.$employee->name" :fte="$summary['fte']" :saving="$summary['saving']" :level="2" />

    <x-activity-table class="mt-6" :activities="$activities" :show-employee="false" title="Aktivitas" description="Diurutkan dari penghematan terbesar." />
</x-layouts.app>
