<?php

namespace App\Http\Controllers;

use App\Enums\ImportMode;
use App\Enums\ImportSource;
use App\Http\Requests\ImportRequest;
use App\Models\Activity;
use App\Models\Department;
use App\Models\Employee;
use App\Models\ImportBatch;
use App\Services\Import\WorkloadImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ImportController extends Controller
{
    public function create(Request $request): View
    {
        $latestId = $request->session()->get('import_batch_id');

        return view('import.create', [
            'latest' => $latestId ? ImportBatch::find($latestId) : null,
            'history' => ImportBatch::latest()->latest('id')->limit(10)->get(),
            'current' => [
                'activities' => Activity::count(),
                'employees' => Employee::count(),
                'departments' => Department::count(),
            ],
        ]);
    }

    public function store(ImportRequest $request, WorkloadImporter $importer): RedirectResponse
    {
        $file = $request->file('file');
        $stored = $file->store('imports', 'local');

        try {
            $batch = $importer->import(
                Storage::disk('local')->path($stored),
                $file->getClientOriginalName(),
                ImportSource::Upload,
                $request->user(),
                $request->mode(),
            );
        } finally {
            Storage::disk('local')->delete($stored);
        }

        return redirect()->route('import.create')->with('import_batch_id', $batch->id);
    }

    /**
     * Dataset contoh mewakili satu perusahaan utuh, jadi tidak pernah dicampur dengan data lain:
     * kalau sudah ada data, dataset contoh menggantikannya setelah dikonfirmasi.
     */
    public function storeSample(Request $request, WorkloadImporter $importer): RedirectResponse
    {
        if (Activity::exists()) {
            $request->validate(
                ['confirm_sample' => ['accepted']],
                ['confirm_sample.accepted' => 'Centang konfirmasi bahwa data yang ada akan diganti dengan dataset contoh.'],
            );
        }

        // Selalu mode ganti. Konfirmasi diperiksa ulang oleh importer di dalam kunci, jadi data yang masuk
        // sesaat setelah pemeriksaan di atas tidak ikut terhapus tanpa konfirmasi.
        $batch = $importer->import(
            database_path('data/workload_assessment_dataset.xlsx'),
            'workload_assessment_dataset.xlsx (contoh)',
            ImportSource::Sample,
            $request->user(),
            ImportMode::Replace,
            confirmed: $request->boolean('confirm_sample'),
        );

        return redirect()->route('import.create')->with('import_batch_id', $batch->id);
    }
}
