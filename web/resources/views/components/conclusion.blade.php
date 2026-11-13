@props(['result', 'title', 'fte', 'saving', 'level' => 3])
{{-- Kesimpulan AI dalam pola kartu: narasi dan prioritas dari AI, angka dari program. --}}
@php($heading = 'h'.$level)
<section {{ $attributes->class(['rounded-lg border border-line bg-white']) }} aria-label="{{ $title }}">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
        <{{ $heading }} class="text-base font-semibold text-ink">{{ $title }}</{{ $heading }}>
        @if ($result['status'] !== 'fresh')
            <x-conclusion-status :status="$result['status']" />
        @endif
    </div>

    <div class="p-5">
        @if ($result['conclusion'])
            <p class="max-w-3xl leading-relaxed text-ink-soft">{{ $result['conclusion']->summary }}</p>
        @else
            <p class="text-sm text-muted">Belum ada kesimpulan. Kesimpulan ditulis setelah semua aktivitas di lingkup ini berhasil dinilai AI.</p>
        @endif

        <div class="mt-5 max-w-xl">
            <x-split-bar :fte="$fte" :saving="$saving" />
            <p class="mt-1.5 text-sm text-ink-soft tabular-nums">
                Estimasi pengurangan beban kerja (dihitung program): <strong class="text-ink">{{ number_format($saving, 4, '.', '') }} FTE</strong> dari {{ number_format($fte, 4, '.', '') }} FTE.
            </p>
        </div>

        @if ($result['priorities'])
            <p class="mt-6 text-sm font-semibold text-ink">Prioritas otomasi</p>
            <ol class="mt-2 max-w-3xl space-y-2.5 text-sm text-ink-soft">
                @foreach ($result['priorities'] as $priority)
                    <li class="flex gap-3">
                        <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-ink text-xs font-semibold text-white">{{ $loop->iteration }}</span>
                        <span><span class="font-semibold text-ink">{{ $priority['label'] }}</span> — {{ $priority['reason'] }}</span>
                    </li>
                @endforeach
            </ol>
        @endif

        @if ($result['status'] === 'stale')
            <p class="mt-4 text-xs text-muted">Angka di lingkup ini berubah setelah kesimpulan ditulis. Jalankan analisis AI lagi untuk memperbaruinya.</p>
        @elseif ($result['status'] === 'waiting' && $result['conclusion'])
            <p class="mt-4 text-xs text-muted">Ini kesimpulan lama. Kesimpulan baru ditulis setelah semua aktivitas di lingkup ini selesai dinilai.</p>
        @endif
    </div>
</section>
