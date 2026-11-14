<x-layouts.app title="Impor data">
    {{-- Sengaja memakai bentuk blok: bentuk pendek yang muncul sebelum blok PHP lain akan ikut tertelan oleh blok itu. --}}
    @php
        $maxMb = \App\Http\Requests\ImportRequest::maxMegabytes();
        $hasData = $current['activities'] > 0;
    @endphp

    <x-page-header title="Impor data" :description="'Unggah file .xlsx berisi aktivitas karyawan (maksimal '.$maxMb.' MB). Jika ada satu baris yang tidak valid, seluruh impor dibatalkan agar data tidak tersimpan sebagian.'" />

    @if ($latest)
        @php
            $importErrors = $latest->errors ?? [];
            $importWarnings = $latest->warnings ?? [];
        @endphp

        @if ($latest->status === \App\Enums\ImportStatus::Succeeded)
            <div role="status" class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-5 py-4 text-emerald-900">
                <div>
                    <p class="font-semibold">Impor berhasil: {{ $latest->created_count }} aktivitas baru, {{ $latest->updated_count }} diperbarui, {{ $latest->unchanged_count }} tidak berubah.</p>
                    <p class="mt-1 text-sm">File: {{ $latest->original_name }}</p>
                </div>
                <a href="{{ route('analysis.index') }}" class="rounded-md bg-ink px-4 py-2 text-sm font-semibold text-white hover:bg-ink-soft">Lanjutkan ke analisis AI</a>
            </div>
        @else
            <div role="alert" class="mb-6 rounded-lg border border-red-200 bg-red-50 px-5 py-4 text-red-900">
                <p class="font-semibold">Impor dibatalkan. Tidak ada data yang disimpan. Perbaiki kesalahan berikut lalu coba lagi:</p>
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
            <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-5 py-4 text-amber-900">
                <p class="font-semibold">Peringatan:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
                    @foreach ($importWarnings as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
        <x-card title="Unggah file Excel" :description="'Format .xlsx, maksimal '.$maxMb.' MB dan '.config('workload.import.max_rows').' baris. Sel berisi rumus akan ditolak.'" class="xl:col-span-8">
            <form method="POST" action="{{ route('import.store') }}" enctype="multipart/form-data">
                @csrf
                <label for="file" class="block text-sm font-medium text-ink-soft">File Excel (.xlsx)</label>
                <input id="file" name="file" type="file" accept=".xlsx" required
                       class="mt-2 block w-full rounded-md border border-dashed border-field bg-white px-3 py-3 text-sm text-ink-soft file:mr-3 file:rounded-md file:border file:border-line file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-ink hover:file:bg-paper">
                @error('file')
                    <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
                @enderror

                @if ($hasData)
                    <p class="mt-5 text-sm text-ink-soft tabular-nums">Data saat ini: {{ $current['activities'] }} aktivitas, {{ $current['employees'] }} karyawan, {{ $current['departments'] }} departemen.</p>
                    <fieldset class="mt-3">
                        <legend class="text-sm font-medium text-ink-soft">Cara impor</legend>
                        <div class="mt-2 space-y-3">
                            <label class="flex gap-3 rounded-md border border-line p-3 has-checked:border-ink has-checked:bg-paper">
                                <input type="radio" name="mode" value="{{ \App\Enums\ImportMode::Merge->value }}" class="mt-1 accent-ink" @checked(old('mode', \App\Enums\ImportMode::Merge->value) === \App\Enums\ImportMode::Merge->value)>
                                <span class="text-sm">
                                    <span class="block font-semibold text-ink">Gabungkan dengan data saat ini</span>
                                    <span class="block text-ink-soft">activity_id baru ditambahkan dan yang sudah ada diperbarui; kalau nama atau deskripsinya berubah, aktivitas itu dinilai ulang oleh AI. Impor ditolak kalau activity_id sudah dipakai karyawan lain, atau employee_id sudah terdaftar dengan nama atau departemen lain.</span>
                                </span>
                            </label>
                            <div>
                                <label class="flex gap-3 rounded-md border border-line p-3 has-checked:border-ink has-checked:bg-paper">
                                    <input type="radio" name="mode" value="{{ \App\Enums\ImportMode::Replace->value }}" class="mt-1 accent-ink" @checked(old('mode') === \App\Enums\ImportMode::Replace->value)>
                                    <span class="text-sm">
                                        <span class="block font-semibold text-ink">Ganti semua data</span>
                                        <span class="block text-ink-soft">Aktivitas, karyawan, departemen, dan hasil analisis yang ada dihapus, lalu diganti isi file ini. Riwayat impor, log keamanan, dan cache AI tetap disimpan.</span>
                                    </span>
                                </label>
                                {{-- Konfirmasi tepat di bawah pilihan yang memerlukannya; hanya diperiksa saat "Ganti semua data" dipilih. --}}
                                <label class="ml-7 mt-2 flex items-start gap-2 text-sm text-ink">
                                    <input type="checkbox" name="confirm_replace" value="1" class="mt-0.5 accent-ink" @checked(old('confirm_replace'))>
                                    <span>Saya mengerti bahwa data yang ada akan dihapus.</span>
                                </label>
                                @error('confirm_replace')
                                    <p class="ml-7 mt-2 text-sm text-red-700">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </fieldset>
                @else
                    <p class="mt-5 text-sm text-ink-soft">Belum ada data. File pertama menjadi data awal.</p>
                @endif

                <button type="submit" class="mt-5 rounded-md bg-ink px-4 py-2 text-sm font-semibold text-white hover:bg-ink-soft">Unggah dan impor</button>
            </form>
        </x-card>

        <x-card title="Dataset contoh" description="60 aktivitas dari 20 karyawan di 4 departemen." class="xl:col-span-4">
            <form method="POST" action="{{ route('import.sample') }}">
                @csrf
                @if ($hasData)
                    <p class="text-sm text-ink-soft">Dataset contoh mewakili satu perusahaan utuh, jadi tidak dicampur dengan data lain: data yang ada akan diganti.</p>
                    <label class="mt-3 flex items-start gap-2 text-sm text-ink">
                        <input type="checkbox" name="confirm_sample" value="1" class="mt-0.5 accent-ink">
                        <span>Ganti data yang ada dengan dataset contoh.</span>
                    </label>
                    @error('confirm_sample')
                        <p class="mt-2 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                @else
                    <p class="text-sm text-ink-soft">Belum punya file? Gunakan dataset contoh untuk mencoba semua fitur.</p>
                @endif
                <button type="submit" class="mt-4 rounded-md border border-line px-4 py-2 text-sm font-semibold text-ink hover:bg-paper">Gunakan dataset contoh</button>
            </form>
        </x-card>
    </div>

    <x-card class="mt-6" title="Riwayat impor" description="Sepuluh impor terakhir, berhasil maupun dibatalkan." flush>
        @if ($history->isEmpty())
            <p class="px-5 py-8 text-center text-sm text-muted">Belum ada impor.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="whitespace-nowrap border-b border-line bg-paper text-left text-xs text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-2.5 font-medium">Waktu</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">File</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Sumber</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Cara</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Status</th>
                            <th scope="col" class="px-4 py-2.5 text-right font-medium">Baru</th>
                            <th scope="col" class="px-4 py-2.5 text-right font-medium">Diperbarui</th>
                            <th scope="col" class="px-4 py-2.5 text-right font-medium">Tidak berubah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($history as $batch)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3 tabular-nums">{{ $batch->created_at->format('d-m-Y H:i') }}</td>
                                <td class="break-all px-4 py-3">{{ $batch->original_name }}</td>
                                <td class="px-4 py-3 text-ink-soft">{{ $batch->source->label() }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-ink-soft">{{ $batch->mode->label() }}</td>
                                <td class="px-4 py-3">{{ $batch->status->label() }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $batch->created_count }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $batch->updated_count }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $batch->unchanged_count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
</x-layouts.app>
