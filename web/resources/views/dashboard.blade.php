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
                <dd class="mt-1 text-2xl font-semibold text-slate-900">{{ $totals['activity_count'] }}</dd>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <dt class="text-sm text-slate-600">Karyawan</dt>
                <dd class="mt-1 text-2xl font-semibold text-slate-900">{{ $totals['employee_count'] }}</dd>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <dt class="text-sm text-slate-600">Departemen</dt>
                <dd class="mt-1 text-2xl font-semibold text-slate-900">{{ $totals['department_count'] }}</dd>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <dt class="text-sm text-slate-600">Total FTE</dt>
                <dd class="mt-1 text-2xl font-semibold text-slate-900">{{ number_format($totals['fte'], 4, '.', '') }}</dd>
            </div>
            <div class="col-span-2 rounded-xl border border-slate-200 bg-white p-5 lg:col-span-1">
                <dt class="text-sm text-slate-600">Potensi penghematan</dt>
                <dd class="mt-1 text-2xl font-semibold text-slate-900">{{ number_format($totals['saving'], 4, '.', '') }} <span class="text-base font-normal text-slate-600">FTE ({{ number_format($totals['saving_percent'], 1, '.', '') }}%)</span></dd>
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
                        {{ $totals['assessed_count'] }} dari {{ $totals['activity_count'] }} aktivitas sudah dinilai, dalam {{ $groupCount }} grup ({{ $consistentGroupCount }} grup levelnya seragam). Model: <span class="font-mono">{{ $model }}</span>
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

        <div class="mt-6 grid gap-4 lg:grid-cols-3">
            <section class="rounded-xl border border-slate-200 bg-white p-5 lg:col-span-2" aria-labelledby="department-chart-title">
                <h2 id="department-chart-title" class="text-lg font-semibold text-slate-900">Perbandingan departemen</h2>
                <p class="text-sm text-slate-600">Total FTE dan potensi penghematan FTE, dihitung program.</p>
                <div class="relative mt-4 h-64">
                    <canvas data-chart="{{ json_encode($departmentChart) }}" role="img" aria-label="Grafik batang total FTE dan potensi penghematan per departemen. Angkanya ada di tabel di bawah."></canvas>
                </div>
            </section>
            <section class="rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="level-chart-title">
                <h2 id="level-chart-title" class="text-lg font-semibold text-slate-900">Sebaran level otomasi</h2>
                <p class="text-sm text-slate-600">
                    High {{ $levels['high'] }} · Medium {{ $levels['medium'] }} · Low {{ $levels['low'] }} · Belum dinilai {{ $levels['unassessed'] }}
                </p>
                <div class="relative mt-4 h-56">
                    <canvas data-chart="{{ json_encode($levelChart) }}" role="img" aria-label="Grafik batang jumlah aktivitas per level otomasi."></canvas>
                </div>
            </section>
        </div>

        <section class="mt-6 overflow-x-auto rounded-xl border border-slate-200 bg-white" aria-labelledby="department-table-title">
            <h2 id="department-table-title" class="px-5 pt-5 text-lg font-semibold text-slate-900">Rincian per departemen</h2>
            <table class="mt-3 min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-100 text-left text-slate-700">
                    <tr>
                        <th scope="col" class="px-4 py-2 font-medium">Departemen</th>
                        <th scope="col" class="px-4 py-2 text-right font-medium">Karyawan</th>
                        <th scope="col" class="px-4 py-2 text-right font-medium">Aktivitas</th>
                        <th scope="col" class="px-4 py-2 text-right font-medium">Total FTE</th>
                        <th scope="col" class="px-4 py-2 text-right font-medium">Potensi hemat FTE</th>
                        <th scope="col" class="px-4 py-2 text-right font-medium">Hemat (%)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($departments as $department)
                        <tr>
                            <td class="px-4 py-2"><a href="{{ route('departments.show', $department['id']) }}" class="font-medium text-slate-900 underline-offset-2 hover:underline">{{ $department['name'] }}</a></td>
                            <td class="px-4 py-2 text-right">{{ $department['employee_count'] }}</td>
                            <td class="px-4 py-2 text-right">{{ $department['activity_count'] }}</td>
                            <td class="px-4 py-2 text-right">{{ number_format($department['fte'], 4, '.', '') }}</td>
                            <td class="px-4 py-2 text-right">{{ number_format($department['saving'], 4, '.', '') }}</td>
                            <td class="px-4 py-2 text-right">{{ number_format($department['saving_percent'], 1, '.', '') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        @if ($topGroups->isNotEmpty())
            <section class="mt-6 overflow-x-auto rounded-xl border border-slate-200 bg-white" aria-labelledby="top-groups-title">
                <h2 id="top-groups-title" class="px-5 pt-5 text-lg font-semibold text-slate-900">Grup dengan penghematan terbesar</h2>
                <table class="mt-3 min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-100 text-left text-slate-700">
                        <tr>
                            <th scope="col" class="px-4 py-2 font-medium">Grup</th>
                            <th scope="col" class="px-4 py-2 text-right font-medium">Aktivitas</th>
                            <th scope="col" class="px-4 py-2 text-right font-medium">Departemen</th>
                            <th scope="col" class="px-4 py-2 text-right font-medium">Total FTE</th>
                            <th scope="col" class="px-4 py-2 text-right font-medium">Potensi hemat FTE</th>
                            <th scope="col" class="px-4 py-2 font-medium">Level seragam</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($topGroups as $group)
                            <tr>
                                <td class="px-4 py-2"><a href="{{ route('groups.show', $group['code']) }}" class="font-medium text-slate-900 underline-offset-2 hover:underline">{{ $group['name'] }}</a></td>
                                <td class="px-4 py-2 text-right">{{ $group['activity_count'] }}</td>
                                <td class="px-4 py-2 text-right">{{ $group['department_count'] }}</td>
                                <td class="px-4 py-2 text-right">{{ number_format($group['fte'], 4, '.', '') }}</td>
                                <td class="px-4 py-2 text-right">{{ number_format($group['saving'], 4, '.', '') }}</td>
                                <td class="px-4 py-2">{{ $group['consistent'] ? 'Ya' : 'Tidak' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @endif

        <div class="mt-6">
            <x-conclusion :result="$company" title="Kesimpulan AI untuk perusahaan" :fte="$totals['fte']" :saving="$totals['saving']" />
        </div>

        <div class="mt-6 flex flex-wrap gap-3 text-sm">
            <a href="{{ route('activities.index') }}" class="rounded-md bg-slate-900 px-4 py-2 font-medium text-white hover:bg-slate-700">Lihat aktivitas</a>
            <a href="{{ route('import.create') }}" class="rounded-md border border-slate-300 px-4 py-2 hover:bg-slate-100">Impor Excel</a>
        </div>
    @endif
</x-layouts.app>
