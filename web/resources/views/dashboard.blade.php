<x-layouts.app title="Dashboard">
    @if (session('status'))
        <p role="status" class="mb-6 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('status') }}</p>
    @endif

    @if (session('error'))
        <p role="alert" class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">{{ session('error') }}</p>
    @endif

    @if (! $hasData)
        <h1 class="text-2xl font-semibold text-ink">Dashboard</h1>
        <div class="mt-6 rounded-lg border border-dashed border-line bg-white p-10 text-center">
            <p class="text-lg text-ink-soft">Belum ada data. Impor file Excel dulu.</p>
            <a href="{{ route('import.create') }}" class="mt-4 inline-block rounded-md bg-ink px-4 py-2 font-medium text-white hover:bg-ink-soft">Impor Excel</a>
        </div>
    @else
        @php($fmt = fn (float $value) => number_format($value, 4, '.', ''))
        @php($analysed = $totals['assessed_count'] > 0)

        {{-- Jawaban utama: berapa beban kerja yang bisa dikurangi. --}}
        <section aria-labelledby="answer" class="max-w-4xl">
            <h1 id="answer" class="text-3xl font-semibold leading-tight tracking-tight text-ink sm:text-4xl tabular-nums">
                @if ($analysed)
                    {{ $fmt($totals['saving']) }} dari {{ $fmt($totals['fte']) }} FTE berpotensi dikurangi lewat otomasi.
                @else
                    Total beban kerja {{ $fmt($totals['fte']) }} FTE.
                @endif
            </h1>
            <p class="mt-3 max-w-2xl text-ink-soft">
                @if ($analysed)
                    Itu {{ number_format($totals['saving_percent'], 1, '.', '') }}% dari beban kerja tahunan {{ $totals['employee_count'] }} karyawan di {{ $totals['department_count'] }} departemen. Angkanya dihitung program dari {{ $totals['assessed_count'] }} aktivitas yang sudah dinilai AI.
                @else
                    Jalankan analisis AI untuk melihat berapa yang bisa dikurangi lewat otomasi dan apa yang perlu dikerjakan lebih dulu.
                @endif
            </p>

            <div class="mt-6">
                <x-split-bar :fte="$totals['fte']" :saving="$totals['saving']" size="lg" />
                <dl class="mt-3 flex flex-wrap gap-x-8 gap-y-2 text-sm tabular-nums">
                    <div class="flex items-center gap-2">
                        <span class="h-3 w-3 rounded-sm bg-beban" aria-hidden="true"></span>
                        <dt class="text-ink-soft">Tetap dikerjakan orang</dt>
                        <dd class="font-semibold text-ink">{{ $fmt($totals['fte'] - $totals['saving']) }} FTE</dd>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="h-3 w-3 rounded-sm bg-hemat" aria-hidden="true"></span>
                        <dt class="text-ink-soft">Berpotensi diotomasi</dt>
                        <dd class="font-semibold text-ink">{{ $fmt($totals['saving']) }} FTE</dd>
                    </div>
                </dl>
            </div>

            <dl class="mt-6 grid grid-cols-2 gap-y-3 border-t border-line pt-4 text-sm sm:grid-cols-4">
                <div><dt class="text-muted">Aktivitas</dt><dd class="text-xl font-semibold text-ink tabular-nums">{{ $totals['activity_count'] }}</dd></div>
                <div><dt class="text-muted">Karyawan</dt><dd class="text-xl font-semibold text-ink tabular-nums">{{ $totals['employee_count'] }}</dd></div>
                <div><dt class="text-muted">Departemen</dt><dd class="text-xl font-semibold text-ink tabular-nums">{{ $totals['department_count'] }}</dd></div>
                <div><dt class="text-muted">Grup aktivitas serupa</dt><dd class="text-xl font-semibold text-ink tabular-nums">{{ $groupCount }}</dd></div>
            </dl>
        </section>

        {{-- Panel analisis AI: tombol, status, dan progres (diperbarui app.js). --}}
        <section
            class="mt-8 rounded-lg border border-line bg-white p-5"
            aria-labelledby="ai-panel-title"
            data-analysis-panel
            data-status-url="{{ route('analysis.status') }}"
            data-active="{{ $latestRun?->status->isActive() ? '1' : '0' }}"
        >
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 id="ai-panel-title" class="text-lg font-semibold text-ink">Analisis AI</h2>
                    <p class="text-sm text-ink-soft">
                        {{ $totals['assessed_count'] }} dari {{ $totals['activity_count'] }} aktivitas sudah dinilai, dalam {{ $groupCount }} grup ({{ $consistentGroupCount }} grup levelnya seragam).
                        Model: <span class="font-medium">{{ $model }}</span>.
                    </p>
                </div>
                <form method="POST" action="{{ route('analysis.start') }}">
                    @csrf
                    <button type="submit" data-analysis-button @disabled($latestRun?->status->isActive()) class="rounded-md bg-ink px-4 py-2 text-sm font-semibold text-white hover:bg-ink-soft disabled:cursor-not-allowed disabled:opacity-50">
                        Jalankan analisis AI
                    </button>
                </form>
            </div>

            @if ($latestRun)
                <dl class="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                    <div>
                        <dt class="text-muted">Status run terakhir</dt>
                        <dd class="font-medium text-ink" data-field="status_label">{{ $latestRun->status->label() }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Tahap</dt>
                        <dd class="font-medium text-ink" data-field="phase_label">{{ $latestRun->phase?->label() ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Langkah</dt>
                        <dd class="font-medium text-ink tabular-nums"><span data-field="done_steps">{{ $latestRun->done_steps }}</span> / <span data-field="total_steps">{{ $latestRun->total_steps }}</span></dd>
                    </div>
                    <div>
                        <dt class="text-muted">Panggilan API / dari cache</dt>
                        <dd class="font-medium text-ink tabular-nums"><span data-field="api_calls">{{ $latestRun->api_calls }}</span> / <span data-field="cache_hits">{{ $latestRun->cache_hits }}</span></dd>
                    </div>
                </dl>
                <progress class="mt-3 block h-2 w-full appearance-none overflow-hidden rounded-sm [&::-moz-progress-bar]:bg-beban [&::-webkit-progress-bar]:bg-paper [&::-webkit-progress-value]:bg-beban" max="{{ max($latestRun->total_steps, 1) }}" value="{{ $latestRun->done_steps }}" aria-label="Progres analisis"></progress>
                <p class="mt-2 text-sm text-ink-soft" data-field="message">{{ $latestRun->message }}</p>
            @endif
        </section>

        {{-- 1. Bagaimana AI menilai setiap aktivitas? --}}
        <section aria-labelledby="q1" class="mt-12">
            <h2 id="q1" class="flex items-center gap-3 text-xl font-semibold text-ink">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-ink text-sm text-white" aria-hidden="true">1</span>
                Bagaimana AI menilai setiap aktivitas?
            </h2>
            <p class="mt-2 max-w-3xl text-sm text-ink-soft">
                AI memberi level otomasi beserta alasan dan rekomendasinya. Penghematan dihitung program: high 70%, medium 40%, dan low 10% dari FTE aktivitas.
            </p>

            <div class="mt-5 grid gap-5 lg:grid-cols-3">
                <div class="rounded-lg border border-line bg-white p-5">
                    <h3 class="font-semibold text-ink">Sebaran level otomasi</h3>
                    @php($levelTotal = max(array_sum($levels), 1))
                    <dl class="mt-4 space-y-3 text-sm">
                        @foreach (['high' => 'High', 'medium' => 'Medium', 'low' => 'Low', 'unassessed' => 'Belum dinilai'] as $key => $label)
                            <div>
                                <div class="flex justify-between"><dt class="text-ink-soft">{{ $label }}</dt><dd class="font-semibold text-ink tabular-nums">{{ $levels[$key] }}</dd></div>
                                <svg viewBox="0 0 100 4" preserveAspectRatio="none" class="mt-1 block h-2 w-full rounded-sm bg-paper" aria-hidden="true">
                                    <rect x="0" y="0" width="{{ round($levels[$key] / $levelTotal * 100, 2) }}" height="4" class="fill-beban" />
                                </svg>
                            </div>
                        @endforeach
                    </dl>
                </div>

                <div class="rounded-lg border border-line bg-white lg:col-span-2">
                    <div class="flex flex-wrap items-baseline justify-between gap-2 px-5 pt-5">
                        <h3 class="font-semibold text-ink">Detail aktivitas</h3>
                        <p class="text-sm text-muted">{{ $analysed ? 'Penghematan terbesar' : 'Beban terbesar' }}, {{ $topActivities->count() }} dari {{ $totals['activity_count'] }}</p>
                    </div>
                    {{-- Daftar, bukan tabel: tetap terbaca di layar HP yang sempit. --}}
                    <ul class="mt-3 divide-y divide-line border-t border-line text-sm">
                        @foreach ($topActivities as $activity)
                            @php($saving = $activity->estimatedFteSaving())
                            <li class="flex items-start justify-between gap-4 px-5 py-3">
                                <div class="min-w-0">
                                    <a href="{{ route('activities.show', $activity->activity_code) }}" class="font-semibold text-ink underline-offset-2 hover:underline">{{ $activity->name }}</a>
                                    <p class="text-xs text-muted">{{ $activity->activity_code }}, {{ $activity->employee->name }}, {{ $activity->employee->department->name }}</p>
                                    @if ($saving !== null)
                                        <p class="mt-1 max-w-xl text-xs leading-relaxed text-ink-soft">{{ $activity->analysis->reason }}</p>
                                    @endif
                                </div>
                                <dl class="shrink-0 text-right tabular-nums">
                                    <dt class="sr-only">Level</dt>
                                    <dd><x-level :activity="$activity" /></dd>
                                    <dt class="sr-only">FTE</dt>
                                    <dd class="mt-1.5 text-xs text-muted">FTE {{ $fmt($activity->fte) }}</dd>
                                    <dt class="sr-only">Hemat FTE</dt>
                                    <dd class="font-semibold text-ink">{{ $saving === null ? '—' : 'Hemat '.$fmt($saving) }}</dd>
                                </dl>
                            </li>
                        @endforeach
                    </ul>
                    <div class="border-t border-line px-5 py-3 text-sm">
                        <a href="{{ route('activities.index') }}" class="font-semibold text-beban underline-offset-2 hover:underline">Lihat aktivitas lainnya ({{ $totals['activity_count'] }} total, dengan filter dan pencarian)</a>
                    </div>
                </div>
            </div>
        </section>

        {{-- 2. Berapa beban kerja yang bisa dikurangi? --}}
        <section aria-labelledby="q2" class="mt-12">
            <h2 id="q2" class="flex items-center gap-3 text-xl font-semibold text-ink">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-ink text-sm text-white" aria-hidden="true">2</span>
                Berapa beban kerja yang bisa dikurangi?
            </h2>
            <p class="mt-2 max-w-3xl text-sm text-ink-soft">Perbandingan total FTE dan potensi penghematannya per departemen.</p>

            <div class="mt-5 grid gap-5 lg:grid-cols-2">
                <div class="rounded-lg border border-line bg-white p-5">
                    <h3 class="font-semibold text-ink">Perbandingan departemen</h3>
                    <div class="relative mt-4 h-64">
                        <canvas data-chart="{{ json_encode($departmentChart) }}" role="img" aria-label="Grafik batang total FTE dan potensi penghematan per departemen. Angkanya ada di tabel di sebelahnya."></canvas>
                    </div>
                </div>

                <div class="overflow-x-auto rounded-lg border border-line bg-white">
                    <h3 class="px-5 pt-5 font-semibold text-ink">Rincian per departemen</h3>
                    <table class="mt-3 min-w-full text-sm">
                        <thead class="border-y border-line bg-paper text-left text-ink-soft">
                            <tr>
                                <th scope="col" class="px-4 py-2 font-medium">Departemen</th>
                                <th scope="col" class="px-4 py-2 text-right font-medium">Total FTE</th>
                                <th scope="col" class="px-4 py-2 text-right font-medium">Hemat FTE</th>
                                <th scope="col" class="px-4 py-2 text-right font-medium">Hemat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($departments as $department)
                                <tr>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('departments.show', $department['id']) }}" class="font-semibold text-ink underline-offset-2 hover:underline">{{ $department['name'] }}</a>
                                        <p class="text-xs text-muted">{{ $department['employee_count'] }} karyawan, {{ $department['activity_count'] }} aktivitas</p>
                                        <x-split-bar :fte="$department['fte']" :saving="$department['saving']" class="mt-2 max-w-48" />
                                    </td>
                                    <td class="px-4 py-3 text-right align-top tabular-nums">{{ $fmt($department['fte']) }}</td>
                                    <td class="px-4 py-3 text-right align-top font-semibold tabular-nums">{{ $fmt($department['saving']) }}</td>
                                    <td class="px-4 py-3 text-right align-top tabular-nums">{{ number_format($department['saving_percent'], 1, '.', '') }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        {{-- 3. Apa yang sebaiknya diotomasi lebih dulu? --}}
        <section aria-labelledby="q3" class="mt-12">
            <h2 id="q3" class="flex items-center gap-3 text-xl font-semibold text-ink">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-ink text-sm text-white" aria-hidden="true">3</span>
                Apa yang sebaiknya diotomasi lebih dulu?
            </h2>
            <p class="mt-2 max-w-3xl text-sm text-ink-soft">Kesimpulan dan urutan prioritas ditulis AI; angkanya tetap dihitung program.</p>

            <div class="mt-5 grid gap-5 lg:grid-cols-5">
                <div class="lg:col-span-3">
                    <x-conclusion :result="$company" title="Kesimpulan AI untuk perusahaan" :fte="$totals['fte']" :saving="$totals['saving']" />
                </div>

                @if ($topGroups->isNotEmpty())
                    <div class="rounded-lg border border-line bg-white lg:col-span-2">
                        <h3 class="px-5 pt-5 font-semibold text-ink">Grup aktivitas dengan penghematan terbesar</h3>
                        <ul class="mt-3 divide-y divide-line text-sm">
                            @foreach ($topGroups as $group)
                                <li class="px-5 py-3">
                                    <div class="flex items-baseline justify-between gap-3">
                                        <a href="{{ route('groups.show', $group['code']) }}" class="font-semibold text-ink underline-offset-2 hover:underline">{{ $group['name'] }}</a>
                                        <span class="font-semibold tabular-nums">{{ $fmt($group['saving']) }}</span>
                                    </div>
                                    <p class="text-xs text-muted">{{ $group['activity_count'] }} aktivitas di {{ $group['department_count'] }} departemen{{ $group['consistent'] ? '' : ', level berbeda' }}</p>
                                </li>
                            @endforeach
                        </ul>
                        <div class="border-t border-line px-5 py-3 text-sm">
                            <a href="{{ route('groups.index') }}" class="font-semibold text-beban underline-offset-2 hover:underline">Semua {{ $groupCount }} grup</a>
                        </div>
                    </div>
                @endif
            </div>

            <h3 class="mt-8 text-lg font-semibold text-ink">Kesimpulan per departemen</h3>
            <div class="mt-4 grid gap-5 md:grid-cols-2">
                @foreach ($departmentConclusions as $department)
                    @php($result = $department['conclusion'])
                    <article class="flex flex-col rounded-lg border border-line bg-white p-5" aria-label="Kesimpulan departemen {{ $department['name'] }}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h4 class="text-base font-semibold text-ink">{{ $department['name'] }}</h4>
                            @if ($result['status'] === 'stale')
                                <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-medium text-amber-900">perlu diperbarui</span>
                            @elseif ($result['status'] === 'waiting')
                                <span class="rounded-full bg-paper px-3 py-1 text-xs font-medium text-ink-soft">menunggu analisis selesai</span>
                            @endif
                        </div>
                        <x-split-bar :fte="$department['fte']" :saving="$department['saving']" class="mt-3" />
                        <p class="mt-1.5 text-xs text-ink-soft tabular-nums">{{ $fmt($department['saving']) }} dari {{ $fmt($department['fte']) }} FTE berpotensi dikurangi</p>
                        @if ($result['conclusion'])
                            <p class="mt-3 line-clamp-4 text-sm leading-relaxed text-ink-soft">{{ $result['conclusion']->summary }}</p>
                        @endif
                        @if ($result['priorities'])
                            <ol class="mt-3 space-y-1 text-sm">
                                @foreach (array_slice($result['priorities'], 0, 3) as $priority)
                                    <li class="flex gap-2"><span class="font-semibold text-ink tabular-nums">{{ $loop->iteration }}.</span><span class="text-ink">{{ $priority['label'] }}</span></li>
                                @endforeach
                            </ol>
                        @endif
                        <a href="{{ route('departments.show', $department['id']) }}" class="mt-4 text-sm font-semibold text-beban underline-offset-2 hover:underline">Buka kesimpulan {{ $department['name'] }}</a>
                    </article>
                @endforeach
            </div>
        </section>

        <div class="mt-10 flex flex-wrap gap-3 text-sm">
            <a href="{{ route('activities.index') }}" class="rounded-md bg-ink px-4 py-2 font-semibold text-white hover:bg-ink-soft">Lihat aktivitas</a>
            <a href="{{ route('employees.index') }}" class="rounded-md border border-line bg-white px-4 py-2 font-semibold text-ink hover:bg-paper">Kesimpulan per karyawan</a>
            <a href="{{ route('export.index') }}" class="rounded-md border border-line bg-white px-4 py-2 font-semibold text-ink hover:bg-paper">Export laporan</a>
        </div>
    @endif
</x-layouts.app>
