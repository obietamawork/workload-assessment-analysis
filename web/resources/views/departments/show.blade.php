<x-layouts.app :title="$department->name">
    @php($fmt = fn (float $value) => number_format($value, 4, '.', ''))

    <x-page-header :title="'Departemen '.$department->name" description="Kesimpulan AI, karyawan, dan aktivitas di departemen ini." :back="route('departments.index')" back-label="Semua departemen" />

    <dl class="grid grid-cols-1 gap-6 sm:grid-cols-3">
        <x-stat label="Karyawan" :value="$summary['employee_count']" :hint="$summary['activity_count'].' aktivitas'" />
        <x-stat label="Total FTE" :value="$fmt($summary['fte'])" hint="Beban kerja tahunan departemen" />
        <x-stat label="Potensi hemat FTE" :value="$fmt($summary['saving'])" :hint="number_format($summary['saving_percent'], 1, '.', '').'% dari FTE departemen'" />
    </dl>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-12">
        <x-conclusion :result="$conclusion" :title="'Kesimpulan AI untuk departemen '.$department->name" :fte="$summary['fte']" :saving="$summary['saving']" :level="2" class="xl:col-span-8" />

        <x-card title="Karyawan" :description="$employees->count().' orang di departemen ini'" flush class="xl:col-span-4">
            <ul class="divide-y divide-line text-sm">
                @foreach ($employees as $employee)
                    <li class="px-5 py-3.5">
                        <div class="flex items-baseline justify-between gap-3">
                            <a href="{{ route('employees.show', $employee['code']) }}" class="font-medium text-ink underline-offset-2 hover:underline">{{ $employee['name'] }}</a>
                            <span class="text-xs text-muted tabular-nums">{{ $employee['code'] }}</span>
                        </div>
                        <x-split-bar :fte="$employee['fte']" :saving="$employee['saving']" class="mt-2" />
                        <p class="mt-1.5 flex justify-between gap-3 text-xs tabular-nums">
                            <span class="text-muted">{{ $employee['activity_count'] }} aktivitas</span>
                            <span class="text-ink-soft">{{ $fmt($employee['saving']) }} dari {{ $fmt($employee['fte']) }} FTE</span>
                        </p>
                    </li>
                @endforeach
            </ul>
        </x-card>
    </div>

    <x-activity-table class="mt-6" :activities="$activities" title="Aktivitas" description="Diurutkan dari penghematan terbesar." />
</x-layouts.app>
