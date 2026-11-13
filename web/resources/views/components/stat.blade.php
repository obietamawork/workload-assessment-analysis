@props(['label', 'value', 'hint' => null])
{{-- Kotak angka yang sama di semua halaman. Dipakai di dalam <dl>. --}}
<div {{ $attributes->class(['rounded-lg border border-line bg-white px-5 py-4']) }}>
    <dt class="text-sm text-muted">{{ $label }}</dt>
    <dd class="mt-1 text-2xl font-semibold tracking-tight text-ink tabular-nums">{{ $value }}</dd>
    @if ($hint)
        <dd class="mt-0.5 text-xs text-muted tabular-nums">{{ $hint }}</dd>
    @endif
</div>
