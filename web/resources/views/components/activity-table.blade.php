@props(['activities', 'title', 'description' => null, 'showEmployee' => true])
{{-- Tabel aktivitas ringkas untuk halaman detail. Kolom karyawan disembunyikan di halaman satu karyawan. --}}
<div {{ $attributes }}>
    <x-card :title="$title" :description="$description" flush>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="whitespace-nowrap border-b border-line bg-paper text-left text-xs text-muted">
                    <tr>
                        <th scope="col" class="px-4 py-2.5 font-medium">Aktivitas</th>
                        @if ($showEmployee)
                            <th scope="col" class="px-4 py-2.5 font-medium">Karyawan</th>
                        @endif
                        <th scope="col" class="px-4 py-2.5 font-medium">Level</th>
                        <th scope="col" class="px-4 py-2.5 text-right font-medium">FTE</th>
                        <th scope="col" class="px-4 py-2.5 text-right font-medium">Hemat FTE</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($activities as $activity)
                        @php($saving = $activity->estimatedFteSaving())
                        <tr>
                            <td class="px-4 py-3">
                                <a href="{{ route('activities.show', $activity->activity_code) }}" class="font-medium text-ink underline-offset-2 hover:underline">{{ $activity->name }}</a>
                                <p class="text-xs text-muted tabular-nums">{{ $activity->activity_code }}</p>
                            </td>
                            @if ($showEmployee)
                                <td class="px-4 py-3 text-ink-soft">{{ $activity->employee->name }}</td>
                            @endif
                            <td class="px-4 py-3"><x-level :activity="$activity" /></td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format($activity->fte, 4, '.', '') }}</td>
                            <td class="px-4 py-3 text-right font-medium tabular-nums">{{ $saving === null ? '—' : number_format($saving, 4, '.', '') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-card>
</div>
