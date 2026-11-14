<x-layouts.guest title="Masuk">
    <div class="rounded-lg border border-line bg-white p-6">
        <h1 class="text-xl font-semibold tracking-tight text-ink">Masuk</h1>
        <p class="mt-1 text-sm text-ink-soft">Masuk untuk melihat analisis beban kerja dan potensi otomasi.</p>

        @if (app()->environment('local'))
            <div class="mt-4 rounded-md border border-line bg-paper px-3 py-2.5 text-sm text-ink-soft">
                Akun demo (hanya tampil di lingkungan lokal): <span class="font-medium text-ink">{{ config('demo.email') }}</span> / <span class="font-medium text-ink">{{ config('demo.password') }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4" novalidate>
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-ink-soft">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}"
                       autocomplete="username" required autofocus
                       class="mt-1.5 block w-full rounded-md border border-field bg-white px-3 py-2 text-ink">
                @error('email')
                    <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-ink-soft">Kata sandi</label>
                <input id="password" name="password" type="password"
                       autocomplete="current-password" required
                       class="mt-1.5 block w-full rounded-md border border-field bg-white px-3 py-2 text-ink">
                @error('password')
                    <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="w-full rounded-md bg-ink px-4 py-2.5 text-sm font-semibold text-white hover:bg-ink-soft">Masuk</button>
        </form>
    </div>
</x-layouts.guest>
