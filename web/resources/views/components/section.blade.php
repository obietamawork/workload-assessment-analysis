@props(['id', 'title', 'number' => null, 'description' => null])
{{-- Bagian halaman: judul (bernomor kalau isinya urutan baca), penjelasan singkat, lalu isinya. Jarak antarbagian selalu sama. --}}
<section aria-labelledby="{{ $id }}" {{ $attributes->class(['mt-12']) }}>
    <h2 id="{{ $id }}" class="flex items-center gap-3 text-lg font-semibold text-ink">
        @if ($number)
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-ink text-sm text-white" aria-hidden="true">{{ $number }}</span>
        @endif
        {{ $title }}
    </h2>
    @if ($description)
        <p @class(['mt-1.5 max-w-3xl text-sm text-ink-soft', 'pl-10' => $number])>{{ $description }}</p>
    @endif
    <div class="mt-5">{{ $slot }}</div>
</section>
