<x-layouts.guest title="File terlalu besar">
    <div class="rounded-xl border border-slate-200 bg-white p-6 text-center">
        <h1 class="text-xl font-semibold text-slate-900">File terlalu besar</h1>
        <p class="mt-2 text-slate-700">Ukuran file Excel maksimal 2 MB. Simpan ulang file hanya dengan data aktivitas, lalu unggah lagi.</p>
        <a href="{{ url('/import') }}" class="mt-4 inline-block rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Kembali ke halaman impor</a>
    </div>
</x-layouts.guest>
