<x-layouts.guest title="Masuk">
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h1 class="text-xl font-semibold text-slate-900">Masuk</h1>
        <p class="mt-1 text-sm text-slate-600">{{ config('app.name') }} · PT ABC</p>

        @if (app()->environment('local'))
            <div class="mt-4 rounded-md border border-sky-200 bg-sky-50 p-3 text-sm text-sky-900">
                Akun demo (hanya tampil di lingkungan lokal): {{ config('demo.email') }} / {{ config('demo.password') }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4" novalidate>
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}"
                       autocomplete="username" required autofocus
                       class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500">
                @error('email')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
                <input id="password" name="password" type="password"
                       autocomplete="current-password" required
                       class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500">
                @error('password')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="w-full rounded-md bg-slate-900 px-4 py-2 font-medium text-white hover:bg-slate-700">Masuk</button>
        </form>
    </div>
</x-layouts.guest>
