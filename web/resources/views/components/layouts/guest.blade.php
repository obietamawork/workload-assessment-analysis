@props(['title' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-paper px-4 py-10 font-sans text-ink antialiased">
    <main class="w-full max-w-sm">
        {{-- Logo dan nama aplikasi sama dengan sidebar, jadi halaman login terasa satu aplikasi. --}}
        <div class="mb-6 flex items-center justify-center gap-3">
            <x-brand-mark class="h-9 w-9" />
            <span class="leading-tight">
                <span class="block font-semibold text-ink">{{ config('app.name') }}</span>
                <span class="block text-sm text-muted">PT ABC</span>
            </span>
        </div>
        {{ $slot }}
    </main>
</body>
</html>
