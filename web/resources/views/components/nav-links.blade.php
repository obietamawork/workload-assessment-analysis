{{--
    Menu dikelompokkan menurut fungsi: ringkasan, hasil analisis, pengelolaan data, dan keamanan.
    Dipakai di sidebar (laptop) dan menu lipat (HP), jadi urutan dan labelnya selalu sama.
--}}
@php
    $groups = [
        'Ringkasan' => [
            ['dashboard', 'Dashboard', 'dashboard', 'dashboard'],
        ],
        'Hasil analisis' => [
            ['activities.index', 'Aktivitas', 'activities.*', 'list'],
            ['groups.index', 'Grup', 'groups.*', 'groups'],
            ['departments.index', 'Departemen', 'departments.*', 'building'],
            ['employees.index', 'Karyawan', 'employees.*', 'person'],
        ],
        'Data' => [
            ['import.create', 'Impor data', 'import.*', 'upload'],
            ['analysis.index', 'Analisis AI', 'analysis.*', 'spark'],
            ['export.index', 'Ekspor laporan', 'export.*', 'download'],
        ],
        'Keamanan' => [
            ['security-log.index', 'Log keamanan', 'security-log.*', 'shield'],
        ],
    ];

    // Ikon garis sederhana (markup tetap milik template, bukan data pengguna).
    $icons = [
        'dashboard' => '<rect x="3" y="3" width="6" height="6" rx="1"/><rect x="11" y="3" width="6" height="6" rx="1"/><rect x="3" y="11" width="6" height="6" rx="1"/><rect x="11" y="11" width="6" height="6" rx="1"/>',
        'list' => '<path d="M8 5h9M8 10h9M8 15h9"/><circle cx="4" cy="5" r=".9"/><circle cx="4" cy="10" r=".9"/><circle cx="4" cy="15" r=".9"/>',
        'groups' => '<circle cx="7" cy="8" r="3"/><circle cx="13" cy="8" r="3"/><circle cx="10" cy="13" r="3"/>',
        'building' => '<rect x="4" y="3" width="12" height="14" rx="1"/><path d="M8 7h1M11 7h1M8 10h1M11 10h1M9 17v-3h2v3"/>',
        'person' => '<circle cx="10" cy="7" r="3"/><path d="M4.5 17c0-3 2.5-5 5.5-5s5.5 2 5.5 5"/>',
        'upload' => '<path d="M10 13V4M6.5 7.5 10 4l3.5 3.5M4 13v3h12v-3"/>',
        'spark' => '<path d="M10 3.5 11.6 8.4 16.5 10l-4.9 1.6L10 16.5l-1.6-4.9L3.5 10l4.9-1.6Z"/>',
        'download' => '<path d="M10 4v9M6.5 9.5 10 13l3.5-3.5M4 13v3h12v-3"/>',
        'shield' => '<path d="M10 3 4.5 5.2V10c0 3.3 2.4 5.7 5.5 6.8 3.1-1.1 5.5-3.5 5.5-6.8V5.2L10 3Z"/>',
    ];
@endphp
<div class="space-y-6">
    @foreach ($groups as $group => $links)
        <div>
            {{-- Nama kelompok dibacakan pembaca layar lewat aria-label daftar, jadi teks yang terlihat disembunyikan darinya agar tidak terdengar dua kali. --}}
            <p class="px-3 text-xs font-medium text-muted" aria-hidden="true">{{ $group }}</p>
            <ul class="mt-1.5 space-y-0.5" aria-label="{{ $group }}">
                @foreach ($links as [$route, $label, $pattern, $icon])
                    <li>
                        <a href="{{ route($route) }}" {!! request()->routeIs($pattern) ? 'aria-current="page" ' : '' !!}class="flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium text-ink-soft hover:bg-paper hover:text-ink aria-[current=page]:bg-paper aria-[current=page]:font-semibold aria-[current=page]:text-ink aria-[current=page]:shadow-[inset_3px_0_0_var(--color-beban)]">
                            <svg viewBox="0 0 20 20" class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$icon] !!}</svg>
                            {{ $label }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</div>
