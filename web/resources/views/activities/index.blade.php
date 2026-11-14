<x-layouts.app title="Aktivitas">
    <x-page-header title="Aktivitas" description="Semua aktivitas hasil impor beserta penilaian AI-nya. Saring per departemen, level, status, atau grup." />

    @if ($matchingCount === 0 && ! array_filter($filters, fn ($value) => $value !== null && $value !== ''))
        <x-empty-state message="Belum ada aktivitas. Impor file Excel terlebih dahulu." :href="route('import.create')" action="Impor Excel" />
    @else
        @php($fmt = fn (float $value) => number_format($value, 4, '.', ''))
        @php($field = 'mt-1.5 block w-full rounded-md border border-field bg-white px-3 py-2 text-sm text-ink placeholder:text-muted')

        <x-card>
            <form method="GET" action="{{ route('activities.index') }}" role="search" aria-label="Saring aktivitas" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-12">
                <label class="block sm:col-span-2 xl:col-span-4">
                    <span class="text-sm font-medium text-ink-soft">Cari</span>
                    <input type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" placeholder="Kode, nama, atau deskripsi" class="{{ $field }}">
                </label>
                <label class="block xl:col-span-2">
                    <span class="text-sm font-medium text-ink-soft">Departemen</span>
                    <select name="department" class="{{ $field }}">
                        <option value="">Semua</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected($filters['department'] === $department->id)>{{ $department->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block xl:col-span-2">
                    <span class="text-sm font-medium text-ink-soft">Level</span>
                    <select name="level" class="{{ $field }}">
                        <option value="">Semua</option>
                        @foreach (\App\Enums\AutomationLevel::cases() as $level)
                            <option value="{{ $level->value }}" @selected($filters['level'] === $level->value)>{{ $level->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block xl:col-span-2">
                    <span class="text-sm font-medium text-ink-soft">Status AI</span>
                    <select name="status" class="{{ $field }}">
                        <option value="">Semua</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block xl:col-span-2">
                    <span class="text-sm font-medium text-ink-soft">Grup</span>
                    <select name="group" class="{{ $field }}">
                        <option value="">Semua</option>
                        @foreach ($groups as $group)
                            <option value="{{ $group->code }}" @selected($filters['group'] === $group->code)>{{ $group->name }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="flex items-center justify-end gap-2 sm:col-span-2 xl:col-span-12">
                    <a href="{{ route('activities.index') }}" class="rounded-md border border-line px-4 py-2 text-sm font-semibold text-ink hover:bg-paper">Hapus filter</a>
                    <button type="submit" class="rounded-md bg-ink px-4 py-2 text-sm font-semibold text-white hover:bg-ink-soft">Terapkan</button>
                </div>
            </form>
        </x-card>

        <x-card class="mt-6" :title="$matchingCount.' aktivitas'" :description="'Total '.$fmt($totalFte).' FTE, potensi hemat '.$fmt($totalSaving).' FTE'" flush>
            @if ($activities->isEmpty())
                <p class="px-5 py-10 text-center text-ink-soft">Tidak ada aktivitas yang cocok dengan filter.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="whitespace-nowrap border-b border-line bg-paper text-left text-xs text-muted">
                            <tr>
                                <th scope="col" class="min-w-64 px-4 py-2.5 font-medium">Aktivitas</th>
                                <th scope="col" class="px-4 py-2.5 font-medium">Karyawan</th>
                                <th scope="col" class="px-4 py-2.5 font-medium">Frekuensi</th>
                                <th scope="col" class="px-4 py-2.5 text-right font-medium">FTE</th>
                                <th scope="col" class="px-4 py-2.5 font-medium">Grup</th>
                                <th scope="col" class="px-4 py-2.5 font-medium">Level</th>
                                <th scope="col" class="px-4 py-2.5 text-right font-medium">Hemat FTE</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($activities as $activity)
                                @php($saving = $activity->estimatedFteSaving())
                                <tr class="align-top">
                                    <td class="px-4 py-3">
                                        <a href="{{ route('activities.show', $activity->activity_code) }}" class="font-medium text-ink underline-offset-2 hover:underline">{{ $activity->name }}</a>
                                        <p class="text-xs text-muted tabular-nums">{{ $activity->activity_code }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="text-ink">{{ $activity->employee->name }}</span>
                                        <p class="text-xs text-muted">{{ $activity->employee->department->name }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <span class="text-ink">{{ $activity->frequency->label() }}</span>
                                        <p class="text-xs text-muted tabular-nums">{{ $activity->volume }} × {{ $activity->duration_minutes }} menit</p>
                                    </td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $fmt($activity->fte) }}</td>
                                    <td class="px-4 py-3 text-ink-soft">
                                        @if ($activity->group)
                                            <a href="{{ route('groups.show', $activity->group->code) }}" class="underline-offset-2 hover:text-ink hover:underline">{{ $activity->group->name }}</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="px-4 py-3"><x-level :activity="$activity" /></td>
                                    <td class="px-4 py-3 text-right font-medium tabular-nums">{{ $saving === null ? '—' : $fmt($saving) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($activities->hasPages())
                <x-slot:footer>
                    <nav class="flex flex-wrap items-center justify-between gap-3" aria-label="Halaman daftar aktivitas">
                        <span class="text-muted tabular-nums">Menampilkan {{ $activities->firstItem() }}–{{ $activities->lastItem() }} dari {{ $activities->total() }}</span>
                        <div class="flex items-center gap-2">
                            @if ($activities->onFirstPage())
                                <span class="rounded-md border border-line px-3 py-1.5 text-muted opacity-60">Sebelumnya</span>
                            @else
                                <a href="{{ $activities->previousPageUrl() }}" class="rounded-md border border-line px-3 py-1.5 font-medium text-ink hover:bg-paper">Sebelumnya</a>
                            @endif
                            <span class="px-1 text-muted tabular-nums">Halaman {{ $activities->currentPage() }} dari {{ $activities->lastPage() }}</span>
                            @if ($activities->hasMorePages())
                                <a href="{{ $activities->nextPageUrl() }}" class="rounded-md border border-line px-3 py-1.5 font-medium text-ink hover:bg-paper">Berikutnya</a>
                            @else
                                <span class="rounded-md border border-line px-3 py-1.5 text-muted opacity-60">Berikutnya</span>
                            @endif
                        </div>
                    </nav>
                </x-slot:footer>
            @endif
        </x-card>
    @endif
</x-layouts.app>
