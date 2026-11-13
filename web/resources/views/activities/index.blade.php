<x-layouts.app title="Aktivitas">
    <h1 class="text-2xl font-semibold text-slate-900">Aktivitas</h1>

    @if ($activities->isEmpty())
        <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
            <p class="text-lg text-slate-700">Belum ada aktivitas. Impor file Excel dulu.</p>
            <a href="{{ route('import.create') }}" class="mt-4 inline-block rounded-md bg-slate-900 px-4 py-2 font-medium text-white hover:bg-slate-700">Impor Excel</a>
        </div>
    @else
        <div class="mt-6 overflow-x-auto rounded-xl border border-slate-200 bg-white">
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
                        <th scope="col" class="px-4 py-3 font-medium">Status AI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($activities as $activity)
                        @php($saving = $activity->estimatedFteSaving())
                        <tr>
                            <td class="whitespace-nowrap px-4 py-2 font-mono text-slate-700">{{ $activity->activity_code }}</td>
                            <td class="px-4 py-2">{{ $activity->employee->name }}</td>
                            <td class="px-4 py-2">{{ $activity->employee->department->name }}</td>
                            <td class="px-4 py-2">{{ $activity->name }}</td>
                            <td class="px-4 py-2">{{ $activity->frequency->label() }}</td>
                            <td class="px-4 py-2 text-right">{{ $activity->volume }}</td>
                            <td class="px-4 py-2 text-right">{{ $activity->duration_minutes }}</td>
                            <td class="px-4 py-2 text-right">{{ number_format($activity->fte, 4, '.', '') }}</td>
                            <td class="px-4 py-2">{{ $activity->group?->name ?? '—' }}</td>
                            <td class="px-4 py-2">{{ $activity->analysis?->automation_level?->label() ?? '—' }}</td>
                            <td class="px-4 py-2 text-right">{{ $saving === null ? '—' : number_format($saving, 4, '.', '') }}</td>
                            <td class="px-4 py-2">{{ $activity->analysis?->status->label() ?? 'Belum dianalisis' }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-50 font-semibold text-slate-900">
                    <tr>
                        <th scope="row" colspan="7" class="px-4 py-3 text-right">Total FTE</th>
                        <td class="px-4 py-3 text-right">{{ $totalFte }}</td>
                        <th scope="row" colspan="2" class="px-4 py-3 text-right">Total hemat</th>
                        <td class="px-4 py-3 text-right">{{ $totalSaving }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif
</x-layouts.app>
