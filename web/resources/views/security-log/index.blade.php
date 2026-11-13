<x-layouts.app title="Log keamanan">
    <h1 class="text-2xl font-semibold text-slate-900">Log keamanan</h1>
    <p class="mt-1 text-sm text-slate-600">50 kejadian terbaru. Hanya bisa dibaca. Password, token, dan key tidak pernah dicatat.</p>

    @if ($logs->isEmpty())
        <p class="mt-6 rounded-xl border border-dashed border-slate-300 bg-white p-6 text-center text-slate-700">Belum ada kejadian.</p>
    @else
        <div class="mt-6 overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-100 text-left text-slate-700">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Waktu</th>
                        <th scope="col" class="px-4 py-3 font-medium">Kejadian</th>
                        <th scope="col" class="px-4 py-3 font-medium">Pengguna</th>
                        <th scope="col" class="px-4 py-3 font-medium">Alamat IP</th>
                        <th scope="col" class="px-4 py-3 font-medium">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($logs as $log)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-2">{{ $log->created_at?->timezone(config('app.timezone'))->format('d-m-Y H:i:s') }}</td>
                            <td class="px-4 py-2">{{ $log->event->label() }}</td>
                            <td class="px-4 py-2">{{ $log->user?->email ?? '—' }}</td>
                            <td class="px-4 py-2 font-mono text-xs">{{ $log->ip_address ?? '—' }}</td>
                            <td class="px-4 py-2 font-mono text-xs text-slate-600">{{ $log->context ? json_encode($log->context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.app>
