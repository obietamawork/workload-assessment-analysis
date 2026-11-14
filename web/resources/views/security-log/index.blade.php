<x-layouts.app title="Log keamanan">
    <x-page-header title="Log keamanan" description="Kejadian penting seperti masuk, impor, analisis, dan unduhan. Hanya bisa dibaca. Kata sandi, token, dan key tidak pernah dicatat." />

    @php($field = 'mt-1.5 block w-full rounded-md border border-field bg-white px-3 py-2 text-sm text-ink')

    <x-filter-card :action="route('security-log.index')" label="Saring log keamanan" :sorting="$sorting">
        <label class="block sm:col-span-2 xl:col-span-4">
            <span class="text-sm font-medium text-ink-soft">Kejadian</span>
            <select name="event" class="{{ $field }}">
                <option value="">Semua kejadian</option>
                @foreach ($events as $option)
                    <option value="{{ $option->value }}" @selected($event === $option)>{{ $option->label() }}</option>
                @endforeach
            </select>
        </label>
    </x-filter-card>

    <x-card class="mt-6" :title="$logs->total().' kejadian'" :description="$sorting->direction === 'desc' ? 'Yang terbaru di atas.' : 'Yang terlama di atas.'" flush>
        @if ($logs->isEmpty())
            <p class="px-5 py-10 text-center text-ink-soft">{{ $event ? 'Tidak ada kejadian yang cocok dengan filter.' : 'Belum ada kejadian.' }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="whitespace-nowrap border-b border-line bg-paper text-left text-xs text-muted">
                        <tr>
                            <x-sort-header column="time" label="Waktu" :sorting="$sorting" />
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
        @endif

        @if ($logs->hasPages())
            <x-slot:footer>
                <x-pagination :paginator="$logs" label="Halaman log keamanan" />
            </x-slot:footer>
        @endif
    </x-card>
</x-layouts.app>
