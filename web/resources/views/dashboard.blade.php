<x-layouts.app title="Dashboard">
    <h1 class="text-2xl font-semibold text-slate-900">Dashboard</h1>

    @if (! $hasData)
        <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
            <p class="text-lg text-slate-700">Belum ada data. Impor file Excel dulu.</p>
            <a href="{{ route('import.create') }}" class="mt-4 inline-block rounded-md bg-slate-900 px-4 py-2 font-medium text-white hover:bg-slate-700">Impor Excel</a>
        </div>
    @else
        <dl class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <dt class="text-sm text-slate-600">Aktivitas</dt>
                <dd class="mt-1 text-2xl font-semibold text-slate-900">{{ $activityCount }}</dd>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <dt class="text-sm text-slate-600">Karyawan</dt>
                <dd class="mt-1 text-2xl font-semibold text-slate-900">{{ $employeeCount }}</dd>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <dt class="text-sm text-slate-600">Departemen</dt>
                <dd class="mt-1 text-2xl font-semibold text-slate-900">{{ $departmentCount }}</dd>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <dt class="text-sm text-slate-600">Total FTE</dt>
                <dd class="mt-1 text-2xl font-semibold text-slate-900">{{ $totalFte }}</dd>
            </div>
        </dl>

        <div class="mt-6 flex gap-3 text-sm">
            <a href="{{ route('activities.index') }}" class="rounded-md bg-slate-900 px-4 py-2 font-medium text-white hover:bg-slate-700">Lihat aktivitas</a>
            <a href="{{ route('import.create') }}" class="rounded-md border border-slate-300 px-4 py-2 hover:bg-slate-100">Impor Excel</a>
        </div>
    @endif
</x-layouts.app>
