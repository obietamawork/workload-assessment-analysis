@props(['action', 'label', 'sorting' => null])
{{--
    Kartu filter yang sama di semua daftar: kolom isian di slot (grid 12 kolom), tombol di kanan bawah.
    Urutan yang sedang dipakai ikut terkirim, jadi menerapkan filter tidak mengacak urutan.
--}}
<x-card>
    <form method="GET" action="{{ $action }}" role="search" aria-label="{{ $label }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-12">
        {{ $slot }}
        @if ($sorting)
            <input type="hidden" name="sort" value="{{ $sorting->column }}">
            <input type="hidden" name="dir" value="{{ $sorting->direction }}">
        @endif
        <div class="flex items-center justify-end gap-2 sm:col-span-2 xl:col-span-12">
            <a href="{{ $action }}" class="rounded-md border border-line px-4 py-2 text-sm font-semibold text-ink hover:bg-paper">Hapus filter</a>
            <button type="submit" class="rounded-md bg-ink px-4 py-2 text-sm font-semibold text-white hover:bg-ink-soft">Terapkan</button>
        </div>
    </form>
</x-card>
