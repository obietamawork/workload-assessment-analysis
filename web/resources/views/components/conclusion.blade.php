@props(['result', 'title', 'fte', 'saving'])
{{-- Kesimpulan AI: narasi dan prioritas dari AI, angka dari program. --}}
<section class="rounded-lg border border-line bg-white p-5" aria-label="{{ $title }}">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h3 class="text-lg font-semibold text-ink">{{ $title }}</h3>
        @if ($result['status'] === 'stale')
            <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-medium text-amber-900">perlu diperbarui</span>
        @elseif ($result['status'] === 'waiting')
            <span class="rounded-full bg-paper px-3 py-1 text-xs font-medium text-ink-soft">menunggu analisis selesai</span>
        @endif
    </div>

    @if ($result['conclusion'])
        <p class="mt-2 max-w-3xl leading-relaxed text-ink-soft">{{ $result['conclusion']->summary }}</p>
    @else
        <p class="mt-2 text-sm text-muted">Belum ada kesimpulan. Kesimpulan ditulis setelah semua aktivitas di lingkup ini berhasil dinilai AI.</p>
    @endif

    <div class="mt-4 max-w-xl">
        <x-split-bar :fte="$fte" :saving="$saving" />
        <p class="mt-1.5 text-sm text-ink-soft tabular-nums">
            Estimasi pengurangan beban kerja (dihitung program): <strong class="text-ink">{{ number_format($saving, 4, '.', '') }} FTE</strong> dari {{ number_format($fte, 4, '.', '') }} FTE.
        </p>
    </div>

    @if ($result['priorities'])
        <h4 class="mt-5 font-semibold text-ink">Prioritas otomasi</h4>
        <ol class="mt-2 space-y-2 text-sm text-ink-soft">
            @foreach ($result['priorities'] as $priority)
                <li class="flex gap-3">
                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-ink text-xs font-semibold text-white">{{ $loop->iteration }}</span>
                    <span><span class="font-semibold text-ink">{{ $priority['label'] }}</span> — {{ $priority['reason'] }}</span>
                </li>
            @endforeach
        </ol>
    @endif

    @if ($result['status'] === 'stale')
        <p class="mt-3 text-xs text-muted">Angka di lingkup ini berubah setelah kesimpulan ditulis. Jalankan analisis AI lagi untuk memperbaruinya.</p>
    @elseif ($result['status'] === 'waiting' && $result['conclusion'])
        <p class="mt-3 text-xs text-muted">Ini kesimpulan lama. Kesimpulan baru ditulis setelah semua aktivitas di lingkup ini selesai dinilai.</p>
    @endif
</section>
