@props(['activities', 'title'])
<section class="mt-6 overflow-x-auto rounded-xl border border-slate-200 bg-white" aria-label="{{ $title }}">
    <h2 class="px-5 pt-5 text-lg font-semibold text-slate-900">{{ $title }}</h2>
    <table class="mt-3 min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-100 text-left text-slate-700">
            <tr>
                <th scope="col" class="px-4 py-2 font-medium">Kode</th>
                <th scope="col" class="px-4 py-2 font-medium">Aktivitas</th>
                <th scope="col" class="px-4 py-2 font-medium">Karyawan</th>
                <th scope="col" class="px-4 py-2 font-medium">Level</th>
                <th scope="col" class="px-4 py-2 text-right font-medium">FTE</th>
                <th scope="col" class="px-4 py-2 text-right font-medium">Hemat FTE</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach ($activities as $activity)
                @php($saving = $activity->estimatedFteSaving())
                <tr>
                    <td class="whitespace-nowrap px-4 py-2 font-mono"><a href="{{ route('activities.show', $activity->activity_code) }}" class="underline-offset-2 hover:underline">{{ $activity->activity_code }}</a></td>
                    <td class="px-4 py-2">{{ $activity->name }}</td>
                    <td class="px-4 py-2">{{ $activity->employee->name }}</td>
                    <td class="px-4 py-2"><x-level :activity="$activity" /></td>
                    <td class="px-4 py-2 text-right">{{ number_format($activity->fte, 4, '.', '') }}</td>
                    <td class="px-4 py-2 text-right">{{ $saving === null ? '—' : number_format($saving, 4, '.', '') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</section>
