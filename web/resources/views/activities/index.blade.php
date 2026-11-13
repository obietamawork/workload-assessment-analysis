<x-layouts.app title="Aktivitas">
    <h1 class="text-2xl font-semibold text-slate-900">Aktivitas</h1>

    @if ($matchingCount === 0 && ! array_filter($filters, fn ($value) => $value !== null && $value !== ''))
        <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
            <p class="text-lg text-slate-700">Belum ada aktivitas. Impor file Excel dulu.</p>
            <a href="{{ route('import.create') }}" class="mt-4 inline-block rounded-md bg-slate-900 px-4 py-2 font-medium text-white hover:bg-slate-700">Impor Excel</a>
        </div>
    @else
        <form method="GET" action="{{ route('activities.index') }}" role="search" class="mt-4 grid gap-3 rounded-xl border border-slate-200 bg-white p-4 text-sm sm:grid-cols-2 lg:grid-cols-6">
            <label class="lg:col-span-2">
                <span class="text-slate-600">Cari</span>
                <input type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" placeholder="Kode, nama, atau deskripsi" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-1.5">
            </label>
            <label>
                <span class="text-slate-600">Departemen</span>
                <select name="department" class="mt-1 w-full rounded-md border border-slate-300 px-2 py-1.5">
                    <option value="">Semua</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected($filters['department'] === $department->id)>{{ $department->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="text-slate-600">Level</span>
                <select name="level" class="mt-1 w-full rounded-md border border-slate-300 px-2 py-1.5">
                    <option value="">Semua</option>
                    @foreach (\App\Enums\AutomationLevel::cases() as $level)
                        <option value="{{ $level->value }}" @selected($filters['level'] === $level->value)>{{ $level->label() }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="text-slate-600">Status AI</span>
                <select name="status" class="mt-1 w-full rounded-md border border-slate-300 px-2 py-1.5">
                    <option value="">Semua</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="text-slate-600">Grup</span>
                <select name="group" class="mt-1 w-full rounded-md border border-slate-300 px-2 py-1.5">
                    <option value="">Semua</option>
                    @foreach ($groups as $group)
                        <option value="{{ $group->code }}" @selected($filters['group'] === $group->code)>{{ $group->name }}</option>
                    @endforeach
                </select>
            </label>
            <div class="flex items-center gap-2 lg:col-span-6">
                <button type="submit" class="rounded-md bg-slate-900 px-4 py-1.5 font-medium text-white hover:bg-slate-700">Terapkan</button>
                <a href="{{ route('activities.index') }}" class="rounded-md border border-slate-300 px-4 py-1.5 hover:bg-slate-100">Reset</a>
            </div>
        </form>

        <p class="mt-4 text-sm text-slate-700" role="status">
            {{ $matchingCount }} aktivitas · Total FTE <strong>{{ number_format($totalFte, 4, '.', '') }}</strong> · Total hemat <strong>{{ number_format($totalSaving, 4, '.', '') }}</strong> FTE
        </p>

        @if ($activities->isEmpty())
            <p class="mt-4 rounded-xl border border-dashed border-slate-300 bg-white p-6 text-center text-slate-700">Tidak ada aktivitas yang cocok dengan filter.</p>
        @else
            <div class="mt-3 overflow-x-auto rounded-xl border border-slate-200 bg-white">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-100 text-left text-slate-700">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-medium">Kode</th>
                            <th scope="col" class="px-4 py-3 font-medium">Karyawan</th>
                            <th scope="col" class="px-4 py-3 font-medium">Departemen</th>
                            <th scope="col" class="px-4 py-3 font-medium">Aktivitas</th>
                            <th scope="col" class="px-4 py-3 font-medium">Frekuensi</th>
                            <th scope="col" class="px-4 py-3 text-right font-medium">Volume</th>
                            <th scope="col" class="px-4 py-3 text-right font-medium">Durasi (menit)</th>
                            <th scope="col" class="px-4 py-3 text-right font-medium">FTE</th>
                            <th scope="col" class="px-4 py-3 font-medium">Grup</th>
                            <th scope="col" class="px-4 py-3 font-medium">Level</th>
                            <th scope="col" class="px-4 py-3 text-right font-medium">Hemat FTE</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($activities as $activity)
                            @php($saving = $activity->estimatedFteSaving())
                            <tr>
                                <td class="whitespace-nowrap px-4 py-2 font-mono"><a href="{{ route('activities.show', $activity->activity_code) }}" class="text-slate-900 underline-offset-2 hover:underline">{{ $activity->activity_code }}</a></td>
                                <td class="px-4 py-2">{{ $activity->employee->name }}</td>
                                <td class="px-4 py-2">{{ $activity->employee->department->name }}</td>
                                <td class="px-4 py-2">{{ $activity->name }}</td>
                                <td class="px-4 py-2">{{ $activity->frequency->label() }}</td>
                                <td class="px-4 py-2 text-right">{{ $activity->volume }}</td>
                                <td class="px-4 py-2 text-right">{{ $activity->duration_minutes }}</td>
                                <td class="px-4 py-2 text-right">{{ number_format($activity->fte, 4, '.', '') }}</td>
                                <td class="px-4 py-2">
                                    @if ($activity->group)
                                        <a href="{{ route('groups.show', $activity->group->code) }}" class="underline-offset-2 hover:underline">{{ $activity->group->name }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-4 py-2"><x-level :activity="$activity" /></td>
                                <td class="px-4 py-2 text-right">{{ $saving === null ? '—' : number_format($saving, 4, '.', '') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($activities->hasPages())
                <nav class="mt-4 flex items-center justify-between text-sm" aria-label="Halaman daftar aktivitas">
                    @if ($activities->onFirstPage())
                        <span class="rounded-md border border-slate-200 px-3 py-1.5 text-slate-400">Sebelumnya</span>
                    @else
                        <a href="{{ $activities->previousPageUrl() }}" class="rounded-md border border-slate-300 px-3 py-1.5 hover:bg-slate-100">Sebelumnya</a>
                    @endif
                    <span class="text-slate-600">Halaman {{ $activities->currentPage() }} dari {{ $activities->lastPage() }}</span>
                    @if ($activities->hasMorePages())
                        <a href="{{ $activities->nextPageUrl() }}" class="rounded-md border border-slate-300 px-3 py-1.5 hover:bg-slate-100">Berikutnya</a>
                    @else
                        <span class="rounded-md border border-slate-200 px-3 py-1.5 text-slate-400">Berikutnya</span>
                    @endif
                </nav>
            @endif
        @endif
    @endif
</x-layouts.app>
