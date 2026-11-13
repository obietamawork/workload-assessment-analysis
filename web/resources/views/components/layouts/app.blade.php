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
    <header class="border-b border-line bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-1 px-4 pt-3 lg:pb-0">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 py-2">
                {{-- Logo: batang terbelah mini, sama dengan elemen utama dashboard. --}}
                <svg viewBox="0 0 24 24" class="h-6 w-6" aria-hidden="true">
                    <rect x="2" y="5" width="20" height="4" rx="1" class="fill-beban" />
                    <rect x="2" y="11" width="12" height="4" rx="1" class="fill-beban" />
                    <rect x="15" y="11" width="7" height="4" rx="1" class="fill-hemat" />
                    <rect x="2" y="17" width="9" height="4" rx="1" class="fill-beban" />
                    <rect x="12" y="17" width="10" height="4" rx="1" class="fill-hemat" />
                </svg>
                <span class="leading-tight">
                    <span class="block font-semibold text-ink">{{ config('app.name') }}</span>
                    <span class="block text-xs text-muted">PT ABC</span>
                </span>
            </a>
            <div class="flex items-center gap-4 text-sm lg:order-last">
                <span class="hidden text-ink-soft sm:inline">{{ auth()->user()?->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-md border border-line px-3 py-1.5 font-medium text-ink hover:bg-paper">Keluar</button>
                </form>
            </div>
            <nav aria-label="Navigasi utama" class="-mb-px flex w-full items-center gap-5 overflow-x-auto whitespace-nowrap text-sm [scrollbar-width:none] lg:w-auto [&::-webkit-scrollbar]:hidden">
                @foreach ([
                    'dashboard' => ['Dashboard', 'dashboard'],
                    'import.create' => ['Impor', 'import.*'],
                    'activities.index' => ['Aktivitas', 'activities.*'],
                    'groups.index' => ['Grup', 'groups.*'],
                    'departments.index' => ['Departemen', 'departments.*'],
                    'employees.index' => ['Karyawan', 'employees.*'],
                    'export.index' => ['Export', 'export.*'],
                    'security-log.index' => ['Log keamanan', 'security-log.*'],
                ] as $routeName => [$label, $pattern])
                    <a href="{{ route($routeName) }}" {!! request()->routeIs($pattern) ? 'aria-current="page" ' : '' !!}class="border-b-2 border-transparent py-3 text-ink-soft hover:text-ink aria-[current=page]:border-beban aria-[current=page]:font-semibold aria-[current=page]:text-ink">{{ $label }}</a>
                @endforeach
            </nav>
        </div>
    </header>
    <main class="mx-auto max-w-6xl px-4 py-8">
        {{ $slot }}
    </main>
</body>
</html>
