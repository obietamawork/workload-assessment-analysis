<x-layouts.guest title="Terlalu banyak permintaan">
    <div class="rounded-lg border border-line bg-white p-6 text-center">
        <h1 class="text-xl font-semibold text-ink">Terlalu banyak permintaan</h1>
        <p class="mt-2 text-ink-soft">Tunggu sekitar satu menit, lalu coba lagi. Batas ini melindungi aplikasi dan biaya AI dari penyalahgunaan.</p>
        <a href="{{ url('/') }}" class="mt-4 inline-block rounded-md bg-ink px-4 py-2 text-sm font-medium text-white hover:bg-ink-soft">Kembali ke dashboard</a>
    </div>
</x-layouts.guest>
