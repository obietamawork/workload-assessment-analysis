@props(['title', 'description' => null, 'back' => null, 'backLabel' => null])
{{-- Kepala halaman yang sama di semua halaman: tautan kembali, judul, info singkat (slot meta), penjelasan, dan aksi di kanan. --}}
<header class="mb-8 flex flex-wrap items-end justify-between gap-4 border-b border-line pb-6">
    <div class="min-w-0">
        @if ($back)
            <a href="{{ $back }}" class="inline-flex items-center gap-1 text-sm text-muted hover:text-ink">
                <svg viewBox="0 0 20 20" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5 7 10l5 5"/></svg>
                {{ $backLabel }}
            </a>
        @endif
        <h1 @class(['text-2xl font-semibold tracking-tight text-ink', 'mt-2' => $back])>{{ $title }}</h1>
        @isset($meta)
            <p class="mt-1 text-sm text-muted">{{ $meta }}</p>
        @endisset
        @if ($description)
            <p class="mt-2 max-w-3xl text-sm text-ink-soft">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</header>
