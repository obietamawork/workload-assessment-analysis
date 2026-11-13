@props(['title' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 py-3">
            <a href="{{ route('dashboard') }}" class="font-semibold text-slate-900">{{ config('app.name') }}</a>
            <nav aria-label="Navigasi utama" class="order-last flex w-full items-center gap-4 overflow-x-auto whitespace-nowrap text-sm text-slate-700 sm:order-none sm:w-auto">
                @foreach (['dashboard' => 'Dashboard', 'import.create' => 'Impor', 'activities.index' => 'Aktivitas'] as $routeName => $label)
                    <a href="{{ route($routeName) }}" aria-current="{{ request()->routeIs($routeName) ? 'page' : 'false' }}" class="py-1 hover:text-slate-900 aria-[current=page]:font-semibold aria-[current=page]:text-slate-900">{{ $label }}</a>
                @endforeach
            </nav>
            <div class="flex items-center gap-4 text-sm">
                <span class="hidden text-slate-600 sm:inline">{{ auth()->user()?->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-md border border-slate-300 px-3 py-1.5 hover:bg-slate-100">Keluar</button>
                </form>
            </div>
        </div>
    </header>
    <main class="mx-auto max-w-6xl px-4 py-8">
        {{ $slot }}
    </main>
</body>
</html>
