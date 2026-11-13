<x-layouts.app title="Export">
    <h1 class="text-2xl font-semibold text-ink">Export</h1>
    <p class="mt-1 text-sm text-muted">
        Semua angka di file dihitung program dari data terbaru. {{ $totals['assessed_count'] }} dari {{ $totals['activity_count'] }} aktivitas sudah dinilai AI.
        @if ($latestRun?->finished_at)
            Analisis terakhir selesai {{ $latestRun->finished_at->timezone(config('app.timezone'))->format('d-m-Y H:i') }}.
        @endif
    </p>

    <div class="mt-6 grid gap-4 lg:grid-cols-3">
        <section class="rounded-lg border border-line bg-white p-5">
            <h2 class="text-lg font-semibold text-ink">results.json</h2>
            <p class="mt-2 text-sm text-ink-soft">Hasil analisis setiap aktivitas dengan format persis seperti di soal: level, alasan, rekomendasi, grup, FTE, estimasi penghematan, dan status. Salinannya juga disimpan di <span class="font-mono">storage/app/private/exports</span>.</p>
            <a href="{{ route('export.results') }}" class="mt-4 inline-block rounded-md bg-ink px-4 py-2 text-sm font-medium text-white hover:bg-ink-soft">Unduh results.json</a>
        </section>
        <section class="rounded-lg border border-line bg-white p-5">
            <h2 class="text-lg font-semibold text-ink">Laporan Excel</h2>
            <p class="mt-2 text-sm text-ink-soft">Empat sheet: Aktivitas, Grup, Karyawan, dan Departemen, termasuk kesimpulan dan prioritas. Teks yang diawali tanda rumus dinetralkan supaya tidak dijalankan Excel.</p>
            <a href="{{ route('export.excel') }}" class="mt-4 inline-block rounded-md bg-ink px-4 py-2 text-sm font-medium text-white hover:bg-ink-soft">Unduh Excel</a>
        </section>
        <section class="rounded-lg border border-line bg-white p-5">
            <h2 class="text-lg font-semibold text-ink">Laporan PDF</h2>
            <p class="mt-2 text-sm text-ink-soft">Ringkasan dan kesimpulan perusahaan, perbandingan departemen, grup prioritas, tabel karyawan, dan lampiran semua aktivitas.</p>
            <a href="{{ route('export.pdf') }}" class="mt-4 inline-block rounded-md bg-ink px-4 py-2 text-sm font-medium text-white hover:bg-ink-soft">Unduh PDF</a>
        </section>
    </div>
    <p class="mt-4 text-xs text-muted">Setiap unduhan dicatat di Log keamanan. Batas: 10 unduhan per menit.</p>
</x-layouts.app>
