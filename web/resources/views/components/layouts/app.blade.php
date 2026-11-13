@props(['title' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-paper font-sans text-ink antialiased">
    {{-- Pengguna keyboard bisa langsung ke isi halaman tanpa melewati semua menu. --}}
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-ink focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">Lewati ke konten utama</a>

    @php($brand = '<svg viewBox="0 0 24 24" class="h-7 w-7 shrink-0" aria-hidden="true"><rect x="2" y="5" width="20" height="4" rx="1" class="fill-beban"/><rect x="2" y="11" width="12" height="4" rx="1" class="fill-beban"/><rect x="15" y="11" width="7" height="4" rx="1" class="fill-hemat"/><rect x="2" y="17" width="9" height="4" rx="1" class="fill-beban"/><rect x="12" y="17" width="10" height="4" rx="1" class="fill-hemat"/></svg>')

    {{-- Sidebar tetap untuk layar lebar: menu berkelompok, pengguna, dan tombol keluar. --}}
    <aside class="fixed inset-y-0 left-0 z-20 hidden w-64 flex-col border-r border-line bg-white lg:flex">
        <a href="{{ route('dashboard') }}" class="flex h-16 shrink-0 items-center gap-3 border-b border-line px-5">
            {!! $brand !!}
            <span class="leading-tight">
                <span class="block text-sm font-semibold text-ink">{{ config('app.name') }}</span>
                <span class="block text-xs text-muted">PT ABC</span>
            </span>
        </a>
        <nav aria-label="Navigasi utama" class="flex-1 overflow-y-auto px-3 py-5">
            <x-nav-links />
        </nav>
        <div class="border-t border-line p-4">
            <p class="truncate text-sm font-medium text-ink">{{ auth()->user()?->name }}</p>
            <p class="truncate text-xs text-muted">{{ auth()->user()?->email }}</p>
            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button type="submit" class="w-full rounded-md border border-line px-3 py-1.5 text-sm font-medium text-ink hover:bg-paper">Keluar</button>
            </form>
        </div>
    </aside>

    {{-- Bar atas untuk HP dan tablet: menu lipat memakai <details>, jadi tetap jalan tanpa JavaScript. --}}
    <header class="sticky top-0 z-20 border-b border-line bg-white lg:hidden">
        <div class="flex h-14 items-center justify-between px-4">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                {!! $brand !!}
                <span class="text-sm font-semibold text-ink">{{ config('app.name') }}</span>
            </a>
            <details>
                <summary class="flex cursor-pointer list-none items-center gap-2 rounded-md border border-line px-3 py-1.5 text-sm font-medium text-ink hover:bg-paper [&::-webkit-details-marker]:hidden">
                    <svg viewBox="0 0 20 20" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><path d="M3 6h14M3 10h14M3 14h14"/></svg>
                    Menu
                </summary>
                <div class="absolute inset-x-0 top-14 max-h-[calc(100vh-3.5rem)] overflow-y-auto border-b border-line bg-white px-3 py-5 shadow-lg">
                    <nav aria-label="Navigasi utama">
                        <x-nav-links />
                    </nav>
                    <div class="mt-5 flex items-center justify-between gap-3 border-t border-line px-3 pt-4">
                        <span class="truncate text-sm text-ink-soft">{{ auth()->user()?->name }}</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded-md border border-line px-3 py-1.5 text-sm font-medium text-ink hover:bg-paper">Keluar</button>
                        </form>
                    </div>
                </div>
            </details>
        </div>
    </header>

    <main id="konten" tabindex="-1" class="lg:pl-64 focus:outline-none">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            {{ $slot }}
        </div>
    </main>
</body>
</html>
