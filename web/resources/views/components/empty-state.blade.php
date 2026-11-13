@props(['message', 'href' => null, 'action' => null])
{{-- Keadaan kosong yang sama di semua halaman: apa yang belum ada, lalu satu langkah untuk melanjutkan. --}}
<div {{ $attributes->class(['rounded-lg border border-dashed border-line bg-white px-6 py-12 text-center']) }}>
    <p class="text-ink-soft">{{ $message }}</p>
    @if ($href)
        <a href="{{ $href }}" class="mt-4 inline-block rounded-md bg-ink px-4 py-2 text-sm font-semibold text-white hover:bg-ink-soft">{{ $action }}</a>
    @endif
</div>
