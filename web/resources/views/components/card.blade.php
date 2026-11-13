@props(['title' => null, 'description' => null, 'flush' => false, 'level' => 2])
{{--
    Kartu standar: kepala (judul, penjelasan, aksi), isi, dan kaki opsional. flush = isi tanpa padding (untuk tabel dan daftar).
    Kartu meregang setinggi barisnya, dan kaki selalu menempel di bawah, jadi tombol di kartu sebaris tetap sejajar.
--}}
@php($heading = 'h'.$level)
<section {{ $attributes->class(['flex flex-col rounded-lg border border-line bg-white']) }}>
    @if ($title)
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line px-5 py-4">
            <div class="min-w-0">
                <{{ $heading }} class="text-base font-semibold text-ink">{{ $title }}</{{ $heading }}>
                @if ($description)
                    <p class="mt-0.5 text-sm text-muted">{{ $description }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex flex-wrap items-center gap-2 text-sm">{{ $actions }}</div>
            @endisset
        </div>
    @endif
    <div @class(['min-w-0 flex-1', 'p-5' => ! $flush])>{{ $slot }}</div>
    @isset($footer)
        <div class="border-t border-line px-5 py-3 text-sm">{{ $footer }}</div>
    @endisset
</section>
