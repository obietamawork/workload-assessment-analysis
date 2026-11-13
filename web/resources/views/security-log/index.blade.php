<x-layouts.app title="Log keamanan">
    <x-page-header title="Log keamanan" description="Kejadian penting seperti login, impor, analisis, dan unduhan. Hanya bisa dibaca. Password, token, dan key tidak pernah dicatat." />

    @if ($logs->isEmpty())
        <x-empty-state message="Belum ada kejadian." />
    @else
        <x-card :title="$logs->count().' kejadian terbaru'" description="Paling banyak 50 kejadian terakhir, yang terbaru di atas." flush>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="whitespace-nowrap border-b border-line bg-paper text-left text-xs text-muted">
                        <tr>
                            <th scope="col" class="px-4 py-2.5 font-medium">Waktu</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Kejadian</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Pengguna</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Alamat IP</th>
                            <th scope="col" class="px-4 py-2.5 font-medium">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($logs as $log)
                            <tr class="align-top">
                                <td class="whitespace-nowrap px-4 py-3 tabular-nums">{{ $log->created_at?->timezone(config('app.timezone'))->format('d-m-Y H:i:s') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-medium text-ink">{{ $log->event->label() }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-ink-soft">{{ $log->user?->email ?? '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-ink-soft">{{ $log->ip_address ?? '—' }}</td>
                                <td class="break-all px-4 py-3 font-mono text-xs text-muted">{{ $log->context ? json_encode($log->context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    @endif
</x-layouts.app>
