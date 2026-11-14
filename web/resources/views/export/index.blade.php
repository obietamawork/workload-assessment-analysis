<x-layouts.app title="Ekspor laporan">
    <x-page-header title="Ekspor laporan" description="Semua angka di file dihitung sistem dari data terbaru, jadi isinya selalu sama dengan yang tampil di aplikasi.">
        <x-slot:meta>
            {{ $totals['assessed_count'] }} dari {{ $totals['activity_count'] }} aktivitas sudah dinilai AI.
            @if ($latestRun?->finished_at)
                Analisis terakhir selesai <span class="whitespace-nowrap tabular-nums">{{ $latestRun->finished_at->timezone(config('app.timezone'))->format('d-m-Y H:i') }}</span>.
            @endif
        </x-slot:meta>
    </x-page-header>

    @php($download = 'inline-block rounded-md bg-ink px-4 py-2 text-sm font-semibold text-white hover:bg-ink-soft')

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <x-card title="results.json" description="Data terstruktur untuk sistem lain">
            <p class="text-sm leading-relaxed text-ink-soft">Hasil analisis setiap aktivitas dalam format JSON: level otomasi, alasan, rekomendasi, grup, FTE, estimasi penghematan, dan status. Salinan terakhir juga disimpan di server sebagai arsip.</p>
            <x-slot:footer>
                <a href="{{ route('export.results') }}" class="{{ $download }}">Unduh results.json</a>
            </x-slot:footer>
        </x-card>

        <x-card title="Laporan Excel" description="Empat lembar kerja untuk diolah lebih lanjut">
            <p class="text-sm leading-relaxed text-ink-soft">Lembar Aktivitas, Grup, Karyawan, dan Departemen, termasuk kesimpulan dan prioritas. Teks yang diawali tanda rumus dinetralkan agar tidak dijalankan sebagai rumus oleh Excel.</p>
            <x-slot:footer>
                <a href="{{ route('export.excel') }}" class="{{ $download }}">Unduh Excel</a>
            </x-slot:footer>
        </x-card>

        <x-card title="Laporan PDF" description="Siap dibaca dan dicetak">
            <p class="text-sm leading-relaxed text-ink-soft">Ringkasan dan kesimpulan perusahaan, perbandingan departemen, grup prioritas, tabel karyawan, dan lampiran aktivitas.</p>
            <x-slot:footer>
                <a href="{{ route('export.pdf') }}" class="{{ $download }}">Unduh PDF</a>
            </x-slot:footer>
        </x-card>
    </div>

    <p class="mt-6 text-xs text-muted">Setiap unduhan dicatat di Log keamanan. Batas: 10 unduhan per menit.</p>
</x-layouts.app>
