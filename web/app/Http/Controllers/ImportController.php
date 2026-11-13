<?php

namespace App\Http\Controllers;

use App\Enums\ImportSource;
use App\Http\Requests\ImportRequest;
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
            );
        } finally {
            Storage::disk('local')->delete($stored);
        }

        return redirect()->route('import.create')->with('import_batch_id', $batch->id);
    }

    public function storeSample(Request $request, WorkloadImporter $importer): RedirectResponse
    {
        $batch = $importer->import(
            database_path('data/workload_assessment_dataset.xlsx'),
            'workload_assessment_dataset.xlsx (contoh)',
            ImportSource::Sample,
            $request->user(),
        );

        return redirect()->route('import.create')->with('import_batch_id', $batch->id);
    }
}
