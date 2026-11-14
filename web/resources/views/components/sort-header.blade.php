@props(['column', 'label', 'sorting', 'align' => 'left'])
{{--
    Judul kolom yang bisa diklik untuk mengurutkan. Status urutan diumumkan lewat aria-sort,
    dan tautannya membawa filter yang sedang dipakai (halaman kembali ke 1).
--}}
@php
    $active = $sorting->isSortedBy($column);
    $href = request()->fullUrlWithQuery(['sort' => $column, 'dir' => $sorting->nextDirection($column), 'page' => null]);
@endphp
<th scope="col" aria-sort="{{ $active ? ($sorting->direction === 'asc' ? 'ascending' : 'descending') : 'none' }}" {{ $attributes->class(['px-4 py-2.5 font-medium', 'text-right' => $align === 'right']) }}>
    <a href="{{ $href }}" @class(['inline-flex items-center gap-1 hover:text-ink', 'flex-row-reverse' => $align === 'right', 'font-semibold text-ink' => $active])>
        {{ $label }}
        <svg viewBox="0 0 12 12" class="h-3 w-3 shrink-0" aria-hidden="true">
            @if ($active && $sorting->direction === 'asc')
                <path d="M6 3 9.5 8h-7Z" fill="currentColor" />
            @elseif ($active)
                <path d="M6 9 2.5 4h7Z" fill="currentColor" />
            @else
                <path d="M6 1.5 8.5 5h-5ZM6 10.5 3.5 7h5Z" fill="currentColor" class="opacity-35" />
            @endif
        </svg>
    </a>
</th>
