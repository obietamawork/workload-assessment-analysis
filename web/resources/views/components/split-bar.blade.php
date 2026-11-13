@props(['fte', 'saving', 'size' => 'sm'])
{{--
    Batang terbelah: biru = beban yang tetap dikerjakan orang, oranye = beban yang berpotensi diotomasi.
    Dibuat dengan SVG (lebar lewat atribut), bukan style inline, supaya CSP tetap ketat.
--}}
@php
    $total = max((float) $fte, 0.0);
    $part = min(max((float) $saving, 0.0), $total);
    $share = $total > 0 ? $part / $total * 100 : 0.0;
    $keep = 100 - $share;
    $gap = $share > 0 && $keep > 0 ? 0.8 : 0.0;
    $label = number_format($total, 4, '.', '').' FTE, '.number_format($part, 4, '.', '').' FTE ('.number_format($share, 1, '.', '').'%) berpotensi diotomasi';
@endphp
<svg viewBox="0 0 100 10" preserveAspectRatio="none" role="img" aria-label="{{ $label }}" {{ $attributes->class(['block w-full overflow-hidden rounded-sm', $size === 'lg' ? 'h-6' : 'h-2.5']) }}>
    <rect x="0" y="0" width="{{ round(max($keep - $gap / 2, 0), 3) }}" height="10" class="fill-beban" />
    @if ($share > 0)
        <rect x="{{ round($keep + $gap / 2, 3) }}" y="0" width="{{ round(max($share - $gap / 2, 0), 3) }}" height="10" class="fill-hemat" />
    @endif
</svg>
