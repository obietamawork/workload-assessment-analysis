<x-layouts.app :title="$activity->activity_code">
    @php($analysis = $activity->analysis)
    @php($assessed = $analysis?->status === \App\Enums\AnalysisStatus::Success && $analysis->automation_level)

    <a href="{{ route('activities.index') }}" class="text-sm text-muted underline-offset-2 hover:underline">← Semua aktivitas</a>
    <h1 class="mt-2 text-2xl font-semibold text-ink"><span class="font-mono">{{ $activity->activity_code }}</span> · {{ $activity->name }}</h1>
    <p class="mt-1 text-ink-soft">{{ $activity->description }}</p>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <section class="rounded-lg border border-line bg-white p-5" aria-labelledby="data-title">
            <h2 id="data-title" class="text-lg font-semibold text-ink">Data dan beban kerja</h2>
            <dl class="mt-3 grid grid-cols-2 gap-3 text-sm">
                <div><dt class="text-muted">Karyawan</dt><dd><a href="{{ route('employees.show', $activity->employee->employee_code) }}" class="font-medium text-ink underline-offset-2 hover:underline">{{ $activity->employee->name }}</a></dd></div>
                <div><dt class="text-muted">Departemen</dt><dd><a href="{{ route('departments.show', $activity->employee->department_id) }}" class="font-medium text-ink underline-offset-2 hover:underline">{{ $activity->employee->department->name }}</a></dd></div>
                <div><dt class="text-muted">Frekuensi</dt><dd class="font-medium text-ink">{{ $activity->frequency->label() }}</dd></div>
                <div><dt class="text-muted">Volume × durasi</dt><dd class="font-medium text-ink">{{ $activity->volume }} × {{ $activity->duration_minutes }} menit</dd></div>
                <div><dt class="text-muted">Menit per tahun</dt><dd class="font-medium text-ink">{{ number_format($activity->annual_minutes, 0, ',', '.') }}</dd></div>
                <div><dt class="text-muted">FTE</dt><dd class="font-medium text-ink">{{ number_format($activity->fte, 4, '.', '') }}</dd></div>
            </dl>
            <p class="mt-3 text-xs text-muted">FTE = menit per tahun ÷ 120000 (250 hari × 480 menit).</p>
        </section>

        <section class="rounded-lg border border-line bg-white p-5" aria-labelledby="ai-title">
            <h2 id="ai-title" class="text-lg font-semibold text-ink">Penilaian AI</h2>
            @if ($assessed)
                <dl class="mt-3 space-y-3 text-sm">
                    <div><dt class="text-muted">Level otomasi</dt><dd class="mt-1"><x-level :activity="$activity" /></dd></div>
                    <div><dt class="text-muted">Alasan</dt><dd class="text-ink">{{ $analysis->reason }}</dd></div>
                    <div><dt class="text-muted">Rekomendasi</dt><dd class="text-ink">{{ $analysis->recommendation }}</dd></div>
                    <div><dt class="text-muted">Penghematan FTE (dihitung program)</dt><dd class="font-medium text-ink">{{ number_format($activity->estimatedFteSaving(), 4, '.', '') }} ({{ number_format($analysis->automation_level->savingRate() * 100, 0) }}% dari FTE)</dd></div>
                </dl>
            @else
                <p class="mt-3 text-sm text-ink-soft">Status: {{ $analysis?->status->label() ?? 'Belum dianalisis' }}</p>
                @if ($analysis?->error)
                    <p class="mt-2 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">{{ $analysis->error }}</p>
                @endif
            @endif

            <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-slate-100 pt-3 text-xs text-muted">
                <div><dt>Grup</dt><dd class="text-ink">
                    @if ($activity->group)
                        <a href="{{ route('groups.show', $activity->group->code) }}" class="underline-offset-2 hover:underline">{{ $activity->group->name }}</a> <span class="font-mono">({{ $activity->group->code }})</span>
                    @else
                        —
                    @endif
                </dd></div>
                <div><dt>Model</dt><dd class="font-mono text-ink">{{ $analysis?->model ?? '—' }}</dd></div>
                <div><dt>Versi prompt</dt><dd class="font-mono text-ink">{{ $analysis?->prompt_version ?? '—' }}</dd></div>
                <div><dt>Asal jawaban</dt><dd class="text-ink">{{ match ($analysis?->source) { 'api' => 'Panggilan API', 'cache' => 'Cache (tanpa biaya)', default => '—' } }}</dd></div>
            </dl>
        </section>
    </div>
</x-layouts.app>
