<x-layouts.app title="Dashboard">
    @if (session('status'))
        <p role="status" class="mb-6 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('status') }}</p>
    @endif

    @if (session('error'))
        <p role="alert" class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">{{ session('error') }}</p>
    @endif

    @if (! $hasData)
        <x-page-header title="Dashboard" description="Ringkasan beban kerja dan potensi otomasi PT ABC." />
        <x-empty-state message="Belum ada data. Impor file Excel terlebih dahulu." :href="route('import.create')" action="Impor Excel" />
    @else
        @php
            $fmt = fn (float $value) => number_format($value, 4, '.', '');
            $analysed = $totals['assessed_count'] > 0;
            $rate = fn (\App\Enums\AutomationLevel $level) => number_format($level->savingRate() * 100, 0).'%';
            $kpis = [
                ['Total FTE', $fmt($totals['fte']), 'Beban kerja tahunan'],
                ['Aktivitas dinilai AI', $totals['assessed_count'].' / '.$totals['activity_count'], null],
                ['Grup serupa', $groupCount, $consistentGroupCount.' levelnya seragam'],
                ['Karyawan', $totals['employee_count'], $totals['department_count'].' departemen'],
            ];
        @endphp

        <x-page-header title="Dashboard" description="Ringkasan beban kerja dan potensi otomasi PT ABC.">
            <x-slot:actions>
                <a href="{{ route('export.index') }}" class="rounded-md border border-line bg-white px-4 py-2 text-sm font-semibold text-ink hover:bg-paper">Ekspor laporan</a>
            </x-slot:actions>
        </x-page-header>

        {{-- Baris pembuka: jawaban utama (8 kolom) dan panel analisis AI (4 kolom). Semua baris memakai garis kolom yang sama. --}}
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
            <section aria-labelledby="answer" class="rounded-lg border border-line bg-white p-6 xl:col-span-8">
                <h2 id="answer" class="text-2xl font-semibold leading-tight tracking-tight text-ink sm:text-3xl tabular-nums">
                    @if ($analysed)
                        {{ $fmt($totals['saving']) }} dari {{ $fmt($totals['fte']) }} FTE berpotensi dikurangi melalui otomasi.
                    @else
                        Total beban kerja {{ $fmt($totals['fte']) }} FTE.
                    @endif
                </h2>
                <p class="mt-3 max-w-2xl text-ink-soft">
                    @if ($analysed)
                        Itu {{ number_format($totals['saving_percent'], 1, '.', '') }}% dari beban kerja tahunan {{ $totals['employee_count'] }} karyawan di {{ $totals['department_count'] }} departemen, dihitung sistem dari {{ $totals['assessed_count'] }} aktivitas yang sudah dinilai AI.
                    @else
                        Jalankan analisis AI untuk melihat berapa yang dapat dikurangi melalui otomasi dan apa yang perlu diprioritaskan.
                    @endif
                </p>
                <div class="mt-6">
                    <x-split-bar :fte="$totals['fte']" :saving="$totals['saving']" size="lg" />
                    <dl class="mt-3 flex flex-wrap gap-x-8 gap-y-2 text-sm tabular-nums">
                        {{-- Kotak warna ada di dalam dt: di dalam dl, sebuah div hanya boleh berisi dt dan dd. --}}
                        <div class="flex items-center gap-2">
                            <dt class="flex items-center gap-2 text-ink-soft"><span class="h-3 w-3 rounded-sm bg-beban" aria-hidden="true"></span>Tetap dikerjakan orang</dt>
                            <dd class="font-semibold text-ink">{{ $fmt($totals['fte'] - $totals['saving']) }} FTE</dd>
                        </div>
                        <div class="flex items-center gap-2">
                            <dt class="flex items-center gap-2 text-ink-soft"><span class="h-3 w-3 rounded-sm bg-hemat" aria-hidden="true"></span>Berpotensi diotomasi</dt>
                            <dd class="font-semibold text-ink">{{ $fmt($totals['saving']) }} FTE</dd>
                        </div>
                    </dl>
                </div>
                <dl class="mt-6 grid grid-cols-2 gap-x-6 gap-y-4 border-t border-line pt-5 sm:grid-cols-4">
                    @foreach ($kpis as [$label, $value, $hint])
                        <div>
                            <dt class="text-sm text-muted">{{ $label }}</dt>
                            <dd class="mt-1 text-xl font-semibold tracking-tight text-ink tabular-nums">{{ $value }}</dd>
                            @if ($hint)
                                <dd class="text-xs text-muted">{{ $hint }}</dd>
                            @endif
                        </div>
                    @endforeach
                </dl>
            </section>

            {{-- Panel analisis AI: tombol, status, dan progres (diperbarui app.js). --}}
            <section
                class="flex flex-col rounded-lg border border-line bg-white p-6 xl:col-span-4"
                aria-labelledby="ai-panel-title"
                data-analysis-panel
                data-status-url="{{ route('analysis.status') }}"
                data-active="{{ $latestRun?->status->isActive() ? '1' : '0' }}"
            >
                <h2 id="ai-panel-title" class="text-base font-semibold text-ink">Analisis AI</h2>

                <dl class="mt-4 text-sm">
                    <dt class="text-muted">Model</dt>
                    <dd class="font-medium text-ink wrap-anywhere">{{ $model }}</dd>
                </dl>

                @if ($latestRun)
                    <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 border-t border-line pt-4 text-sm">
                        <div>
                            <dt class="text-muted">Status</dt>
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
                            <dt class="text-muted">API / dari cache</dt>
                            <dd class="font-medium text-ink tabular-nums"><span data-field="api_calls">{{ $latestRun->api_calls }}</span> / <span data-field="cache_hits">{{ $latestRun->cache_hits }}</span></dd>
                        </div>
                    </dl>
                    <progress class="mt-5 block h-2 w-full appearance-none overflow-hidden rounded-sm [&::-moz-progress-bar]:bg-beban [&::-webkit-progress-bar]:bg-paper [&::-webkit-progress-value]:bg-beban" max="{{ max($latestRun->total_steps, 1) }}" value="{{ $latestRun->done_steps }}" aria-label="Progres analisis"></progress>
                    <p class="mt-2 text-sm text-ink-soft" data-field="message">{{ $latestRun->message }}</p>
                @else
                    <p class="mt-5 text-sm text-ink-soft">Belum pernah dijalankan.</p>
                @endif

                <form method="POST" action="{{ route('analysis.start') }}" class="mt-auto pt-6">
                    @csrf
                    <button type="submit" data-analysis-button @disabled($latestRun?->status->isActive()) class="w-full rounded-md bg-ink px-4 py-2.5 text-sm font-semibold text-white hover:bg-ink-soft disabled:cursor-not-allowed disabled:opacity-50">
                        Jalankan analisis AI
                    </button>
                    <p class="mt-2 text-center text-xs text-muted">Penilaian yang sudah pernah dibuat diambil dari cache, tanpa biaya tambahan.</p>
                </form>
            </section>
        </div>

        <x-section id="q1" number="1" title="Bagaimana AI menilai setiap aktivitas?" description="AI memberi level otomasi, alasan, dan rekomendasi untuk setiap aktivitas. Angka penghematannya dihitung sistem.">
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
                <x-card title="Detail aktivitas" :description="($analysed ? 'Penghematan terbesar' : 'Beban terbesar').', '.$topActivities->count().' dari '.$totals['activity_count'].' aktivitas'" :level="3" flush class="xl:col-span-8">
                    {{-- Daftar, bukan tabel: tetap terbaca di layar HP yang sempit. --}}
                    <ul class="divide-y divide-line text-sm">
                        @foreach ($topActivities as $activity)
                            @php($saving = $activity->estimatedFteSaving())
                            <li class="flex items-start justify-between gap-4 px-5 py-3.5">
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
                    <x-slot:footer>
                        <a href="{{ route('activities.index') }}" class="font-semibold text-link underline-offset-2 hover:underline">Lihat aktivitas lengkap, dengan filter dan pencarian</a>
                    </x-slot:footer>
                </x-card>

                <div class="space-y-6 xl:col-span-4">
                    <x-card title="Sebaran level otomasi" :level="3">
                        @php($levelTotal = max(array_sum($levels), 1))
                        <dl class="space-y-4 text-sm">
                            @foreach (['high' => 'High', 'medium' => 'Medium', 'low' => 'Low', 'unassessed' => 'Belum dinilai'] as $key => $label)
                                <div class="flex flex-wrap justify-between">
                                    <dt class="text-ink-soft">{{ $label }}</dt>
                                    <dd class="font-semibold text-ink tabular-nums">{{ $levels[$key] }}</dd>
                                    <dd class="mt-1.5 w-full" aria-hidden="true">
                                        <svg viewBox="0 0 100 4" preserveAspectRatio="none" class="block h-2 w-full rounded-sm bg-paper">
                                            <rect x="0" y="0" width="{{ round($levels[$key] / $levelTotal * 100, 2) }}" height="4" class="fill-beban" />
                                        </svg>
                                    </dd>
                                </div>
                            @endforeach
                        </dl>
                    </x-card>

                    <x-card title="Cara menghitung" :level="3">
                        <dl class="space-y-3 text-sm">
                            <div>
                                <dt class="font-medium text-ink">FTE</dt>
                                <dd class="text-ink-soft">Menit per tahun ÷ {{ number_format(config('workload.work_days_per_year') * config('workload.minutes_per_day'), 0, '', "\u{202F}") }}. Menit per tahun = volume × durasi × {{ config('workload.work_days_per_year') }} (harian), {{ config('workload.work_weeks_per_year') }} (mingguan), atau {{ config('workload.months_per_year') }} (bulanan).</dd>
                            </div>
                            <div>
                                <dt class="font-medium text-ink">Penghematan</dt>
                                <dd class="text-ink-soft">FTE × {{ $rate(\App\Enums\AutomationLevel::High) }} untuk high, {{ $rate(\App\Enums\AutomationLevel::Medium) }} untuk medium, {{ $rate(\App\Enums\AutomationLevel::Low) }} untuk low.</dd>
                            </div>
                            <div>
                                <dt class="font-medium text-ink">Pembagian tugas</dt>
                                <dd class="text-ink-soft">AI menilai level, alasan, dan rekomendasi. Semua angka dihitung sistem.</dd>
                            </div>
                        </dl>
                    </x-card>
                </div>
            </div>
        </x-section>

        <x-section id="q2" number="2" title="Berapa beban kerja yang bisa dikurangi?" description="Perbandingan total FTE dan potensi penghematannya per departemen.">
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
                <x-card title="Perbandingan departemen" :level="3" class="xl:col-span-8">
                    <div class="relative h-80">
                        <canvas data-chart="{{ json_encode($departmentChart) }}" role="img" aria-label="Grafik batang total FTE dan potensi penghematan per departemen. Angkanya ada di rincian per departemen."></canvas>
                    </div>
                </x-card>

                <x-card title="Rincian per departemen" :level="3" flush class="xl:col-span-4">
                    <ul class="divide-y divide-line text-sm">
                        @foreach ($departments as $department)
                            <li class="px-5 py-3.5">
                                <div class="flex items-baseline justify-between gap-3">
                                    <a href="{{ route('departments.show', $department['id']) }}" class="font-semibold text-ink underline-offset-2 hover:underline">{{ $department['name'] }}</a>
                                    <span class="font-semibold text-ink tabular-nums">{{ number_format($department['saving_percent'], 1, '.', '') }}%</span>
                                </div>
                                <x-split-bar :fte="$department['fte']" :saving="$department['saving']" class="mt-2" />
                                <p class="mt-1.5 text-xs text-muted tabular-nums">{{ $fmt($department['saving']) }} dari {{ $fmt($department['fte']) }} FTE, {{ $department['employee_count'] }} karyawan</p>
                            </li>
                        @endforeach
                    </ul>
                </x-card>
            </div>
        </x-section>

        <x-section id="q3" number="3" title="Apa yang sebaiknya diotomasi terlebih dahulu?" description="Kesimpulan dan urutan prioritas ditulis AI; angkanya tetap dihitung sistem.">
            <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
                <x-conclusion :result="$company" title="Kesimpulan AI untuk perusahaan" :fte="$totals['fte']" :saving="$totals['saving']" class="xl:col-span-8" />

                @if ($topGroups->isNotEmpty())
                    <x-card title="Grup penghematan terbesar" :level="3" flush class="xl:col-span-4">
                        <ul class="divide-y divide-line text-sm">
                            @foreach ($topGroups as $group)
                                <li class="px-5 py-3.5">
                                    <div class="flex items-baseline justify-between gap-3">
                                        <a href="{{ route('groups.show', $group['code']) }}" class="font-semibold text-ink underline-offset-2 hover:underline">{{ $group['name'] }}</a>
                                        <span class="font-semibold tabular-nums">{{ $fmt($group['saving']) }}</span>
                                    </div>
                                    <p class="text-xs text-muted">{{ $group['activity_count'] }} aktivitas di {{ $group['department_count'] }} departemen{{ $group['consistent'] ? '' : ', level berbeda' }}</p>
                                </li>
                            @endforeach
                        </ul>
                        <x-slot:footer>
                            <a href="{{ route('groups.index') }}" class="font-semibold text-link underline-offset-2 hover:underline">Semua {{ $groupCount }} grup</a>
                        </x-slot:footer>
                    </x-card>
                @endif
            </div>

            <div class="mt-10 flex flex-wrap items-baseline justify-between gap-3">
                <h3 class="text-base font-semibold text-ink">Kesimpulan per departemen</h3>
                <a href="{{ route('employees.index') }}" class="text-sm font-semibold text-link underline-offset-2 hover:underline">Kesimpulan per karyawan</a>
            </div>
            <div class="mt-4 grid grid-cols-1 gap-6 md:grid-cols-2">
                @foreach ($departmentConclusions as $department)
                    @php($result = $department['conclusion'])
                    <x-card :title="$department['name']" :level="4" aria-label="Kesimpulan departemen {{ $department['name'] }}">
                        @if ($result['status'] !== 'fresh')
                            <x-slot:actions><x-conclusion-status :status="$result['status']" /></x-slot:actions>
                        @endif
                        <x-split-bar :fte="$department['fte']" :saving="$department['saving']" />
                        <p class="mt-1.5 text-xs text-ink-soft tabular-nums">{{ $fmt($department['saving']) }} dari {{ $fmt($department['fte']) }} FTE berpotensi dikurangi</p>
                        @if ($result['conclusion'])
                            <p class="mt-4 line-clamp-4 text-sm leading-relaxed text-ink-soft">{{ $result['conclusion']->summary }}</p>
                        @endif
                        @if ($result['priorities'])
                            <ol class="mt-4 space-y-1 text-sm">
                                @foreach (array_slice($result['priorities'], 0, 3) as $priority)
                                    <li class="flex gap-2"><span class="font-semibold text-ink tabular-nums">{{ $loop->iteration }}.</span><span class="text-ink">{{ $priority['label'] }}</span></li>
                                @endforeach
                            </ol>
                        @endif
                        <x-slot:footer>
                            <a href="{{ route('departments.show', $department['id']) }}" class="font-semibold text-link underline-offset-2 hover:underline">Buka kesimpulan {{ $department['name'] }}</a>
                        </x-slot:footer>
                    </x-card>
                @endforeach
            </div>
        </x-section>
    @endif
</x-layouts.app>
