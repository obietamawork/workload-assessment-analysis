@props(['paginator', 'label'])
{{-- Navigasi halaman yang sama di semua daftar. Tautannya membawa filter dan urutan yang sedang dipakai. --}}
<nav class="flex flex-wrap items-center justify-between gap-3" aria-label="{{ $label }}">
    <span class="text-muted tabular-nums">
        @if ($paginator->count() > 0)
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}
        @else
            Tidak ada data di halaman ini
        @endif
    </span>
    <div class="flex items-center gap-2">
        @if ($paginator->onFirstPage())
            <span class="rounded-md border border-line px-3 py-1.5 text-muted opacity-60">Sebelumnya</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="rounded-md border border-line px-3 py-1.5 font-medium text-ink hover:bg-paper">Sebelumnya</a>
        @endif
        <span class="px-1 text-muted tabular-nums">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="rounded-md border border-line px-3 py-1.5 font-medium text-ink hover:bg-paper">Berikutnya</a>
        @else
            <span class="rounded-md border border-line px-3 py-1.5 text-muted opacity-60">Berikutnya</span>
        @endif
    </div>
</nav>
