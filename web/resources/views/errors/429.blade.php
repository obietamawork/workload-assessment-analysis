<x-layouts.guest title="Terlalu banyak permintaan">
    <div class="rounded-xl border border-slate-200 bg-white p-6 text-center">
        <h1 class="text-xl font-semibold text-slate-900">Terlalu banyak permintaan</h1>
        <p class="mt-2 text-slate-700">Tunggu sekitar satu menit, lalu coba lagi. Batas ini melindungi aplikasi dan biaya AI dari penyalahgunaan.</p>
        <a href="{{ url('/') }}" class="mt-4 inline-block rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Kembali ke dashboard</a>
    </div>
</x-layouts.guest>
