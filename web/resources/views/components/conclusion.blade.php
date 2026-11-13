@props(['result', 'title', 'fte', 'saving'])
{{-- Kesimpulan AI: narasi dan prioritas dari AI, angka dari program. --}}
<section class="rounded-xl border border-slate-200 bg-white p-5" aria-label="{{ $title }}">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-semibold text-slate-900">{{ $title }}</h2>
        @if ($result['status'] === 'stale')
            <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-medium text-amber-900">perlu diperbarui</span>
        @elseif ($result['status'] === 'waiting')
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">menunggu analisis selesai</span>
        @endif
    </div>

    @if ($result['conclusion'])
        <p class="mt-2 text-slate-700">{{ $result['conclusion']->summary }}</p>
    @else
        <p class="mt-2 text-sm text-slate-600">Belum ada kesimpulan. Kesimpulan ditulis setelah semua aktivitas di lingkup ini berhasil dinilai AI.</p>
    @endif

    <p class="mt-3 text-sm text-slate-700">
        Estimasi pengurangan beban kerja (dihitung program):
        <strong>{{ number_format($saving, 4, '.', '') }} FTE</strong> dari {{ number_format($fte, 4, '.', '') }} FTE.
    </p>

    @if ($result['priorities'])
        <h3 class="mt-4 font-medium text-slate-900">Prioritas otomasi</h3>
        <ol class="mt-2 list-decimal space-y-1 pl-5 text-sm text-slate-700">
            @foreach ($result['priorities'] as $priority)
                <li><span class="font-medium text-slate-900">{{ $priority['label'] }}</span> — {{ $priority['reason'] }}</li>
            @endforeach
        </ol>
    @endif

    @if ($result['status'] === 'stale')
        <p class="mt-3 text-xs text-slate-600">Angka di lingkup ini berubah setelah kesimpulan ditulis. Jalankan analisis AI lagi untuk memperbaruinya.</p>
    @elseif ($result['status'] === 'waiting' && $result['conclusion'])
        <p class="mt-3 text-xs text-slate-600">Ini kesimpulan lama. Kesimpulan baru ditulis setelah semua aktivitas di lingkup ini selesai dinilai.</p>
    @endif
</section>
