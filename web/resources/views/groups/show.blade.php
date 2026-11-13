<x-layouts.app :title="$group->name">
    <a href="{{ route('groups.index') }}" class="text-sm text-slate-600 underline-offset-2 hover:underline">← Semua grup</a>
    <h1 class="mt-2 text-2xl font-semibold text-slate-900">{{ $group->name }}</h1>
    <p class="mt-1 font-mono text-sm text-slate-500">{{ $group->code }}</p>
    <p class="mt-2 text-slate-700">{{ $group->description }}</p>

    <dl class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4"><dt class="text-sm text-slate-600">Aktivitas</dt><dd class="mt-1 text-xl font-semibold text-slate-900">{{ $summary['activity_count'] }}</dd></div>
        <div class="rounded-xl border border-slate-200 bg-white p-4"><dt class="text-sm text-slate-600">Departemen</dt><dd class="mt-1 text-xl font-semibold text-slate-900">{{ $summary['department_count'] }}</dd></div>
        <div class="rounded-xl border border-slate-200 bg-white p-4"><dt class="text-sm text-slate-600">Total FTE</dt><dd class="mt-1 text-xl font-semibold text-slate-900">{{ number_format($summary['fte'], 4, '.', '') }}</dd></div>
        <div class="rounded-xl border border-slate-200 bg-white p-4"><dt class="text-sm text-slate-600">Potensi hemat FTE</dt><dd class="mt-1 text-xl font-semibold text-slate-900">{{ number_format($summary['saving'], 4, '.', '') }}</dd></div>
    </dl>

    @unless ($summary['consistent'])
        <p class="mt-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">Anggota grup ini mendapat level yang berbeda. Lihat alasan setiap aktivitas di bawah.</p>
    @endunless

    <div class="mt-6 overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-100 text-left text-slate-700">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">Kode</th>
                    <th scope="col" class="px-4 py-3 font-medium">Aktivitas</th>
                    <th scope="col" class="px-4 py-3 font-medium">Karyawan</th>
                    <th scope="col" class="px-4 py-3 font-medium">Departemen</th>
                    <th scope="col" class="px-4 py-3 font-medium">Level</th>
                    <th scope="col" class="px-4 py-3 font-medium">Alasan</th>
                    <th scope="col" class="px-4 py-3 text-right font-medium">FTE</th>
                    <th scope="col" class="px-4 py-3 text-right font-medium">Hemat FTE</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($members as $activity)
                    @php($saving = $activity->estimatedFteSaving())
                    <tr>
                        <td class="whitespace-nowrap px-4 py-2 font-mono"><a href="{{ route('activities.show', $activity->activity_code) }}" class="underline-offset-2 hover:underline">{{ $activity->activity_code }}</a></td>
                        <td class="px-4 py-2">{{ $activity->name }}</td>
                        <td class="px-4 py-2">{{ $activity->employee->name }}</td>
                        <td class="px-4 py-2">{{ $activity->employee->department->name }}</td>
                        <td class="px-4 py-2"><x-level :activity="$activity" /></td>
                        <td class="px-4 py-2 text-slate-700">{{ $saving === null ? '—' : $activity->analysis->reason }}</td>
                        <td class="px-4 py-2 text-right">{{ number_format($activity->fte, 4, '.', '') }}</td>
                        <td class="px-4 py-2 text-right">{{ $saving === null ? '—' : number_format($saving, 4, '.', '') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.app>
