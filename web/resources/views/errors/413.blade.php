<x-layouts.guest title="File terlalu besar">
    <div class="rounded-lg border border-line bg-white p-6 text-center">
        <h1 class="text-xl font-semibold text-ink">File terlalu besar</h1>
        <p class="mt-2 text-ink-soft">Ukuran file Excel maksimal {{ \App\Http\Requests\ImportRequest::maxMegabytes() }} MB. Simpan ulang file hanya dengan data aktivitas, lalu unggah lagi.</p>
        <a href="{{ url('/import') }}" class="mt-4 inline-block rounded-md bg-ink px-4 py-2 text-sm font-semibold text-white hover:bg-ink-soft">Kembali ke halaman impor</a>
    </div>
</x-layouts.guest>
