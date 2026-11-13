<x-layouts.app :title="$activity->activity_code">
    @php($analysis = $activity->analysis)
    @php($assessed = $analysis?->status === \App\Enums\AnalysisStatus::Success && $analysis->automation_level)
    @php($fmt = fn (float $value) => number_format($value, 4, '.', ''))
    {{-- Ribuan dipisah spasi tipis (17 500), bukan titik, supaya tidak tertukar dengan titik desimal FTE (0.1458). --}}
    @php($thousands = fn (int|float $value) => number_format($value, 0, '', "\u{202F}"))
    @php($minutesPerFte = $thousands(config('workload.work_days_per_year') * config('workload.minutes_per_day')))

    <x-page-header :title="$activity->name" :description="$activity->description" :back="route('activities.index')" back-label="Semua aktivitas">
        <x-slot:meta>{{ $activity->activity_code }}</x-slot:meta>
    </x-page-header>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        <x-card title="Penilaian AI" class="xl:col-span-8 xl:self-start">
            @if ($assessed)
                <div class="flex flex-wrap gap-x-10 gap-y-4">
                    <div>
                        <p class="text-sm text-muted">Level otomasi</p>
                        <div class="mt-1.5"><x-level :activity="$activity" /></div>
                    </div>
                    <div>
                        <p class="text-sm text-muted">Penghematan FTE (dihitung program)</p>
                        <p class="mt-1 tabular-nums"><span class="text-lg font-semibold text-ink">{{ $fmt($activity->estimatedFteSaving()) }}</span> <span class="text-sm text-muted">= {{ number_format($analysis->automation_level->savingRate() * 100, 0) }}% dari {{ $fmt($activity->fte) }} FTE</span></p>
                    </div>
                </div>
                <dl class="mt-6 space-y-5 border-t border-line pt-5">
                    <div>
                        <dt class="text-sm font-semibold text-ink">Alasan</dt>
                        <dd class="mt-1 max-w-3xl wrap-break-word leading-relaxed text-ink-soft">{{ $analysis->reason }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-semibold text-ink">Rekomendasi</dt>
                        <dd class="mt-1 max-w-3xl wrap-break-word leading-relaxed text-ink-soft">{{ $analysis->recommendation }}</dd>
                    </div>
                </dl>
            @else
                <p class="text-ink-soft">Status: {{ $analysis?->status->label() ?? 'Belum dianalisis' }}</p>
                @if ($analysis?->error)
                    <p class="mt-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800 wrap-anywhere">{{ $analysis->error }}</p>
                @endif
            @endif
        </x-card>

        <div class="space-y-6 xl:col-span-4">
            <x-card title="Beban kerja">
                <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                    <div><dt class="text-muted">Karyawan</dt><dd><a href="{{ route('employees.show', $activity->employee->employee_code) }}" class="font-medium text-ink underline-offset-2 hover:underline">{{ $activity->employee->name }}</a></dd></div>
                    <div><dt class="text-muted">Departemen</dt><dd><a href="{{ route('departments.show', $activity->employee->department_id) }}" class="font-medium text-ink underline-offset-2 hover:underline">{{ $activity->employee->department->name }}</a></dd></div>
                    <div><dt class="text-muted">Frekuensi</dt><dd class="font-medium text-ink">{{ $activity->frequency->label() }}</dd></div>
                    <div><dt class="text-muted">Volume × durasi</dt><dd class="font-medium text-ink tabular-nums">{{ $activity->volume }} × {{ $activity->duration_minutes }} menit</dd></div>
                    <div><dt class="text-muted">Menit per tahun</dt><dd class="font-medium text-ink tabular-nums">{{ $thousands($activity->annual_minutes) }}</dd></div>
                    <div><dt class="text-muted">FTE</dt><dd class="font-medium text-ink tabular-nums">{{ $fmt($activity->fte) }}</dd></div>
                </dl>
                <p class="mt-4 border-t border-line pt-3 text-xs text-muted">FTE = menit per tahun ÷ {{ $minutesPerFte }} ({{ config('workload.work_days_per_year') }} hari × {{ config('workload.minutes_per_day') }} menit).</p>
            </x-card>

            <x-card title="Asal penilaian">
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-muted">Grup</dt>
                        <dd class="text-ink">
                            @if ($activity->group)
                                <a href="{{ route('groups.show', $activity->group->code) }}" class="font-medium underline-offset-2 hover:underline">{{ $activity->group->name }}</a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div><dt class="text-muted">Model</dt><dd class="break-all font-mono text-xs text-ink">{{ $analysis?->model ?? '—' }}</dd></div>
                    <div><dt class="text-muted">Versi prompt</dt><dd class="font-mono text-xs text-ink">{{ $analysis?->prompt_version ?? '—' }}</dd></div>
                    <div><dt class="text-muted">Asal jawaban</dt><dd class="text-ink">{{ match ($analysis?->source) { 'api' => 'Panggilan API', 'cache' => 'Cache (tanpa biaya)', default => '—' } }}</dd></div>
                </dl>
            </x-card>
        </div>
    </div>
</x-layouts.app>
