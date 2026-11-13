@props(['status'])
{{-- Status kesimpulan AI sebagai teks. Hanya yang perlu perhatian yang diberi latar, supaya mata langsung ke sana. --}}
@php($label = ['fresh' => 'terbaru', 'stale' => 'perlu diperbarui', 'waiting' => 'menunggu analisis'][$status] ?? $status)
<span {{ $attributes->class([
    'inline-block whitespace-nowrap text-xs font-medium',
    'text-muted' => $status === 'fresh',
    'rounded-full bg-amber-100 px-2.5 py-0.5 text-amber-900' => $status === 'stale',
    'rounded-full bg-paper px-2.5 py-0.5 text-ink-soft' => $status === 'waiting',
]) }}>{{ $label }}</span>
