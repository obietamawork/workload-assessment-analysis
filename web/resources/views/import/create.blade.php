<x-layouts.app title="Impor Excel">
    <h1 class="text-2xl font-semibold text-ink">Impor Excel</h1>
    <p class="mt-1 text-sm text-muted">Unggah file .xlsx berisi aktivitas (maksimal 2 MB). Jika ada satu saja baris yang salah, seluruh impor dibatalkan.</p>

    @if ($latest)
        @php
            $importErrors = $latest->errors ?? [];
            $importWarnings = $latest->warnings ?? [];
        @endphp

        @if ($latest->status === \App\Enums\ImportStatus::Succeeded)
            <div role="status" class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-emerald-900">
                <div>
                    <p class="font-medium">Impor berhasil: {{ $latest->created_count }} aktivitas baru, {{ $latest->updated_count }} diperbarui, {{ $latest->unchanged_count }} tidak berubah.</p>
                    <p class="mt-1 text-sm">File: {{ $latest->original_name }}</p>
                </div>
                <a href="{{ route('dashboard') }}" class="rounded-md bg-ink px-4 py-2 text-sm font-semibold text-white hover:bg-ink-soft">Lanjut: jalankan analisis AI di dashboard</a>
            </div>
        @else
            <div class="mt-6 rounded-lg border border-red-200 bg-red-50 p-4 text-red-900">
                <p class="font-medium">Impor dibatalkan. Tidak ada data yang disimpan. Perbaiki kesalahan berikut lalu coba lagi:</p>
                <p class="mt-1 text-sm">File: {{ $latest->original_name }}</p>
                <ul class="mt-3 list-disc space-y-1 pl-5 text-sm">
                    @foreach (array_slice($importErrors, 0, 50) as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
                @if (count($importErrors) > 50)
                    <p class="mt-2 text-sm">…dan {{ count($importErrors) - 50 }} kesalahan lainnya.</p>
                @endif
            </div>
        @endif

        @if (count($importWarnings) > 0)
            <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-amber-900">
                <p class="font-medium">Peringatan:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
                    @foreach ($importWarnings as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    @endif

    <div class="mt-6 grid gap-4 md:grid-cols-2">
        <form method="POST" action="{{ route('import.store') }}" enctype="multipart/form-data" class="rounded-lg border border-line bg-white p-5">
            @csrf
            <label for="file" class="block text-sm font-medium text-ink-soft">File Excel (.xlsx)</label>
            <input id="file" name="file" type="file" accept=".xlsx" required
                   class="mt-2 block w-full text-sm text-ink-soft file:mr-3 file:rounded-md file:border-0 file:bg-paper file:px-3 file:py-2 file:text-ink hover:file:bg-slate-200">
            @error('file')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
            <button type="submit" class="mt-4 rounded-md bg-ink px-4 py-2 font-medium text-white hover:bg-ink-soft">Unggah dan impor</button>
        </form>

        <form method="POST" action="{{ route('import.sample') }}" class="rounded-lg border border-line bg-white p-5">
            @csrf
            <p class="text-sm text-ink-soft">Belum punya file? Coba dengan dataset contoh (60 aktivitas).</p>
            <button type="submit" class="mt-4 rounded-md border border-line px-4 py-2 font-medium hover:bg-paper">Pakai dataset contoh</button>
        </form>
    </div>

    <h2 class="mt-10 text-lg font-semibold text-ink">Riwayat impor</h2>
    @if ($history->isEmpty())
        <p class="mt-2 text-sm text-muted">Belum ada impor.</p>
    @else
        <div class="mt-3 overflow-x-auto rounded-lg border border-line bg-white">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-paper text-muted">
                    <tr>
                        <th class="px-4 py-2 font-medium">Waktu</th>
                        <th class="px-4 py-2 font-medium">File</th>
                        <th class="px-4 py-2 font-medium">Sumber</th>
                        <th class="px-4 py-2 font-medium">Status</th>
                        <th class="px-4 py-2 text-right font-medium">Baru</th>
                        <th class="px-4 py-2 text-right font-medium">Berubah</th>
                        <th class="px-4 py-2 text-right font-medium">Sama</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($history as $batch)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-2">{{ $batch->created_at->format('d-m-Y H:i') }}</td>
                            <td class="break-all px-4 py-2">{{ $batch->original_name }}</td>
                            <td class="px-4 py-2">{{ $batch->source->label() }}</td>
                            <td class="px-4 py-2">{{ $batch->status->label() }}</td>
                            <td class="px-4 py-2 text-right">{{ $batch->created_count }}</td>
                            <td class="px-4 py-2 text-right">{{ $batch->updated_count }}</td>
                            <td class="px-4 py-2 text-right">{{ $batch->unchanged_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.app>
