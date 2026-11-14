@props(['latestRun', 'model', 'from' => 'dashboard', 'detailsLink' => false])
{{--
    Panel analisis AI: status run terakhir, progres, dan tombol untuk menjalankan. Angka dan status
    diperbarui app.js lewat [data-analysis-panel] dan [data-field] selama run berjalan.
    "from" menentukan halaman tujuan setelah tombol ditekan (hanya dashboard atau halaman Analisis AI).
--}}
<section
    {{ $attributes->class(['flex flex-col rounded-lg border border-line bg-white p-6']) }}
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
        <input type="hidden" name="from" value="{{ $from === 'analysis' ? 'analysis' : 'dashboard' }}">
        <button type="submit" data-analysis-button @disabled($latestRun?->status->isActive()) class="w-full rounded-md bg-ink px-4 py-2.5 text-sm font-semibold text-white hover:bg-ink-soft disabled:cursor-not-allowed disabled:opacity-50">
            Jalankan analisis AI
        </button>
        <p class="mt-2 text-center text-xs text-muted">Permintaan yang sama persis dengan sebelumnya diambil dari cache, tanpa biaya tambahan.</p>
        @if ($detailsLink)
            <p class="mt-3 text-center text-sm"><a href="{{ route('analysis.index') }}" class="font-semibold text-link underline-offset-2 hover:underline">Cara kerja dan riwayat analisis</a></p>
        @endif
    </form>
</section>
