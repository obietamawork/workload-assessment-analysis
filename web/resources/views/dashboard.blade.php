<x-layouts.app title="Dashboard">
    <h1 class="text-2xl font-semibold text-slate-900">Dashboard</h1>

    @if (session('status'))
        <p role="status" class="mt-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif

    @if (session('error'))
        <p role="alert" class="mt-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</p>
    @endif

    @if (! $hasData)
        <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
            <p class="text-lg text-slate-700">Belum ada data. Impor file Excel dulu.</p>
            <a href="{{ route('import.create') }}" class="mt-4 inline-block rounded-md bg-slate-900 px-4 py-2 font-medium text-white hover:bg-slate-700">Impor Excel</a>
        </div>
    @else
        <dl class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-5">
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <dt class="text-sm text-slate-600">Aktivitas</dt>
                <dd class="mt-1 text-2xl font-semibold text-slate-900">{{ $activityCount }}</dd>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <dt class="text-sm text-slate-600">Karyawan</dt>
                <dd class="mt-1 text-2xl font-semibold text-slate-900">{{ $employeeCount }}</dd>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <dt class="text-sm text-slate-600">Departemen</dt>
                <dd class="mt-1 text-2xl font-semibold text-slate-900">{{ $departmentCount }}</dd>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <dt class="text-sm text-slate-600">Total FTE</dt>
                <dd class="mt-1 text-2xl font-semibold text-slate-900">{{ $totalFte }}</dd>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <dt class="text-sm text-slate-600">Potensi penghematan</dt>
                <dd class="mt-1 text-2xl font-semibold text-slate-900">{{ $totalSaving }} <span class="text-base font-normal text-slate-600">FTE ({{ $savingPercent }}%)</span></dd>
            </div>
        </dl>

        <section
            class="mt-6 rounded-xl border border-slate-200 bg-white p-5"
            aria-labelledby="ai-panel-title"
            data-analysis-panel
            data-status-url="{{ route('analysis.status') }}"
            data-active="{{ $latestRun?->status->isActive() ? '1' : '0' }}"
        >
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 id="ai-panel-title" class="text-lg font-semibold text-slate-900">Analisis AI</h2>
                    <p class="text-sm text-slate-600">
                        {{ $assessedCount }} dari {{ $activityCount }} aktivitas sudah dinilai, dalam {{ $groupCount }} grup. Model: <span class="font-mono">{{ $model }}</span>
                    </p>
                </div>
                <form method="POST" action="{{ route('analysis.start') }}">
                    @csrf
                    <button type="submit" data-analysis-button @disabled($latestRun?->status->isActive()) class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 disabled:cursor-not-allowed disabled:opacity-50">
                        Jalankan analisis AI
                    </button>
                </form>
            </div>

            @if ($latestRun)
                <dl class="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                    <div>
                        <dt class="text-slate-600">Status run terakhir</dt>
                        <dd class="font-medium text-slate-900" data-field="status_label">{{ $latestRun->status->label() }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-600">Tahap</dt>
                        <dd class="font-medium text-slate-900" data-field="phase_label">{{ $latestRun->phase?->label() ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-600">Langkah</dt>
                        <dd class="font-medium text-slate-900"><span data-field="done_steps">{{ $latestRun->done_steps }}</span> / <span data-field="total_steps">{{ $latestRun->total_steps }}</span></dd>
                    </div>
                    <div>
                        <dt class="text-slate-600">Panggilan API / dari cache</dt>
                        <dd class="font-medium text-slate-900"><span data-field="api_calls">{{ $latestRun->api_calls }}</span> / <span data-field="cache_hits">{{ $latestRun->cache_hits }}</span></dd>
                    </div>
                </dl>
                <progress class="mt-3 h-2 w-full" max="{{ max($latestRun->total_steps, 1) }}" value="{{ $latestRun->done_steps }}" aria-label="Progres analisis"></progress>
                <p class="mt-2 text-sm text-slate-700" data-field="message">{{ $latestRun->message }}</p>
            @endif
        </section>

        @if ($companyConclusion)
            <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="company-conclusion-title">
                <h2 id="company-conclusion-title" class="text-lg font-semibold text-slate-900">Kesimpulan AI untuk perusahaan</h2>
                <p class="mt-2 text-slate-700">{{ $companyConclusion->summary }}</p>
                <p class="mt-3 text-sm text-slate-700">Estimasi pengurangan beban kerja (dihitung program): <strong>{{ $totalSaving }} FTE</strong> dari {{ $totalFte }} FTE.</p>
                <h3 class="mt-4 font-medium text-slate-900">Prioritas otomasi</h3>
                <ol class="mt-2 list-decimal space-y-1 pl-5 text-sm text-slate-700">
                    @foreach ($companyConclusion->priorities as $priority)
                        <li><span class="font-medium text-slate-900">{{ $groupNames[$priority['code']] ?? $priority['code'] }}</span> — {{ $priority['reason'] }}</li>
                    @endforeach
                </ol>
            </section>
        @endif

        <div class="mt-6 flex flex-wrap gap-3 text-sm">
            <a href="{{ route('activities.index') }}" class="rounded-md bg-slate-900 px-4 py-2 font-medium text-white hover:bg-slate-700">Lihat aktivitas</a>
            <a href="{{ route('import.create') }}" class="rounded-md border border-slate-300 px-4 py-2 hover:bg-slate-100">Impor Excel</a>
        </div>
    @endif
</x-layouts.app>
