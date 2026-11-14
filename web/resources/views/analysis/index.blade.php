<x-layouts.app title="Analisis AI">
    @if (session('status'))
        <p role="status" class="mb-6 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('status') }}</p>
    @endif

    @if (session('error'))
        <p role="alert" class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">{{ session('error') }}</p>
    @endif

    <x-page-header title="Analisis AI" description="AI menilai potensi otomasi setiap aktivitas, mengelompokkan aktivitas serupa, dan menulis kesimpulan. Semua angka FTE dihitung sistem." />

    @if ($totals['activity_count'] === 0)
        <x-empty-state message="Belum ada aktivitas. Impor file Excel terlebih dahulu." :href="route('import.create')" action="Impor Excel" />
    @else
        @php
            $pending = $totals['activity_count'] - $totals['assessed_count'];
            $stages = [
                ['Mengelompokkan aktivitas serupa', 'Satu permintaan ke AI berisi seluruh aktivitas, jadi aktivitas serupa dari karyawan, departemen, atau file impor yang berbeda masuk ke grup yang sama.'],
                ['Menilai potensi otomasi', 'Setiap grup dinilai high, medium, atau low beserta alasan dan rekomendasinya, sehingga aktivitas serupa mendapat penilaian yang konsisten.'],
                ['Menulis kesimpulan', 'Ringkasan dan prioritas otomasi per karyawan, per departemen, dan untuk perusahaan. Angka FTE dan penghematannya dihitung sistem, bukan AI.'],
            ];
        @endphp

        <dl class="grid grid-cols-1 gap-6 sm:grid-cols-3">
            <x-stat label="Aktivitas dinilai AI" :value="$totals['assessed_count'].' / '.$totals['activity_count']" hint="Berhasil dinilai dari seluruh aktivitas" />
            <x-stat label="Belum dinilai" :value="$pending" :hint="$pending > 0 ? 'Jalankan analisis untuk menilainya' : 'Semua aktivitas sudah dinilai'" />
            <x-stat label="Grup aktivitas serupa" :value="$groupCount" hint="Dibentuk dari seluruh data sekaligus" />
        </dl>

        <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-12">
            <x-card title="Cara kerja analisis" description="Tiga tahap, berurutan, untuk seluruh data sekaligus." class="xl:col-span-8">
                <ol class="space-y-4">
                    @foreach ($stages as [$title, $text])
                        <li class="flex gap-3">
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-ink text-xs font-semibold text-white" aria-hidden="true">{{ $loop->iteration }}</span>
                            <div>
                                <p class="font-semibold text-ink">{{ $title }}</p>
                                <p class="mt-0.5 max-w-2xl text-sm leading-relaxed text-ink-soft">{{ $text }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
                <dl class="mt-6 grid grid-cols-1 gap-4 border-t border-line pt-5 text-sm md:grid-cols-2">
                    <div>
                        <dt class="font-semibold text-ink">Jawaban AI diperiksa</dt>
                        <dd class="mt-0.5 text-ink-soft">Setiap jawaban wajib mengikuti format yang ditentukan dan diperiksa sebelum dipakai. Jika tidak valid, AI diminta memperbaikinya; gangguan sementara dicoba ulang otomatis.</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-ink">Permintaan yang sama tidak dibayar dua kali</dt>
                        <dd class="mt-0.5 text-ink-soft">Kalau data, model, dan versi prompt persis sama dengan analisis sebelumnya, jawabannya diambil dari cache. Menambah atau mengubah aktivitas membuat pengelompokan, dan grup yang anggotanya berubah, dinilai ulang. Karena itu, jalankan analisis setelah semua file selesai diimpor.</dd>
                    </div>
                </dl>
            </x-card>

            <x-analysis-panel :latest-run="$latestRun" :model="$model" from="analysis" class="xl:col-span-4" />
        </div>

        <x-card class="mt-6" title="Riwayat analisis" description="Sepuluh analisis terakhir, yang terbaru di atas." flush>
            @if ($runs->isEmpty())
                <p class="px-5 py-8 text-center text-sm text-muted">Belum ada analisis.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="whitespace-nowrap border-b border-line bg-paper text-left text-xs text-muted">
                            <tr>
                                <th scope="col" class="px-4 py-2.5 font-medium">Mulai</th>
                                <th scope="col" class="px-4 py-2.5 font-medium">Selesai</th>
                                <th scope="col" class="px-4 py-2.5 font-medium">Status</th>
                                <th scope="col" class="px-4 py-2.5 text-right font-medium">Langkah</th>
                                <th scope="col" class="px-4 py-2.5 text-right font-medium">API / dari cache</th>
                                <th scope="col" class="px-4 py-2.5 text-right font-medium">Gagal</th>
                                <th scope="col" class="px-4 py-2.5 font-medium">Pesan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($runs as $run)
                                <tr class="align-top">
                                    <td class="whitespace-nowrap px-4 py-3 tabular-nums">{{ ($run->started_at ?? $run->created_at)?->timezone(config('app.timezone'))->format('d-m-Y H:i') }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 tabular-nums">{{ $run->finished_at?->timezone(config('app.timezone'))->format('d-m-Y H:i') ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 font-medium text-ink">{{ $run->status->label() }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $run->done_steps }} / {{ $run->total_steps }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $run->api_calls }} / {{ $run->cache_hits }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $run->failed_steps }}</td>
                                    <td class="min-w-64 px-4 py-3 text-ink-soft wrap-break-word">{{ $run->message ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    @endif
</x-layouts.app>
