<x-layouts.app :title="$group->name">
    @php($fmt = fn (float $value) => number_format($value, 4, '.', ''))
    @php($percent = $summary['fte'] > 0 ? $summary['saving'] / $summary['fte'] * 100 : 0.0)

    <x-page-header :title="$group->name" :description="$group->description" :back="route('groups.index')" back-label="Semua grup">
        <x-slot:meta>{{ $group->code }}</x-slot:meta>
    </x-page-header>

    <dl class="grid grid-cols-1 gap-6 sm:grid-cols-3">
        <x-stat label="Aktivitas" :value="$summary['activity_count']" :hint="'di '.$summary['department_count'].' departemen'" />
        <x-stat label="Total FTE" :value="$fmt($summary['fte'])" hint="Beban kerja tahunan grup" />
        <x-stat label="Potensi hemat FTE" :value="$fmt($summary['saving'])" :hint="number_format($percent, 1, '.', '').'% dari FTE grup'" />
    </dl>

    @unless ($summary['consistent'])
        <p class="mt-6 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">Anggota grup ini mendapat level yang berbeda. Lihat alasan setiap aktivitas di bawah.</p>
    @endunless

    <x-card class="mt-6" title="Anggota grup" description="Satu solusi otomasi bisa dipakai untuk semua aktivitas ini." flush>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="whitespace-nowrap border-b border-line bg-paper text-left text-xs text-muted">
                    <tr>
                        <th scope="col" class="px-4 py-2.5 font-medium">Aktivitas</th>
                        <th scope="col" class="px-4 py-2.5 font-medium">Karyawan</th>
                        <th scope="col" class="px-4 py-2.5 font-medium">Level</th>
                        <th scope="col" class="px-4 py-2.5 font-medium">Alasan AI</th>
                        <th scope="col" class="px-4 py-2.5 text-right font-medium">FTE</th>
                        <th scope="col" class="px-4 py-2.5 text-right font-medium">Hemat FTE</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($members as $activity)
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
                            <td class="px-4 py-3"><x-level :activity="$activity" /></td>
                            <td class="min-w-64 px-4 py-3 text-ink-soft">{{ $saving === null ? '—' : $activity->analysis->reason }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $fmt($activity->fte) }}</td>
                            <td class="px-4 py-3 text-right font-medium tabular-nums">{{ $saving === null ? '—' : $fmt($saving) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-card>
</x-layouts.app>
