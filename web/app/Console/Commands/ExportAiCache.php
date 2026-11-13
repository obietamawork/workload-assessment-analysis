<?php

namespace App\Console\Commands;

use App\Models\AiCacheEntry;
use App\Services\Ai\Prompt;
use Illuminate\Console\Command;

class ExportAiCache extends Command
{
    protected $signature = 'workload:export-ai-cache {--path= : Lokasi file (bawaan: database/data/ai-cache-snapshot.json)}';

    protected $description = 'Simpan jawaban AI yang valid untuk prompt dan model saat ini sebagai snapshot, supaya penguji bisa melihat hasil AI tanpa API key';

    public function handle(): int
    {
        $versions = collect(['grouping', 'analysis', 'conclusion'])->mapWithKeys(fn (string $name) => [$name => Prompt::load($name)->version]);
        $model = (string) config('ai.openrouter.model');

        // Hanya jawaban untuk prompt dan model yang dipakai sekarang; jawaban versi lama tidak akan pernah terpakai.
        $entries = AiCacheEntry::where('model', $model)
            ->whereIn('prompt_version', $versions->values())
            ->orderBy('stage')
            ->orderBy('cache_key')
            ->get()
            ->map(fn (AiCacheEntry $entry) => [
                'cache_key' => $entry->cache_key,
                'stage' => $entry->stage,
                'prompt_version' => $entry->prompt_version,
                'response' => json_decode($entry->response, true),
                'prompt_tokens' => $entry->prompt_tokens,
                'completion_tokens' => $entry->completion_tokens,
            ])
            ->all();

        $path = $this->option('path') ?: database_path('data/ai-cache-snapshot.json');
        file_put_contents($path, json_encode([
            'generated_at' => now()->toIso8601String(),
            'model' => $model,
            'prompt_versions' => $versions->all(),
            'entries' => $entries,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");

        $this->info(count($entries)." jawaban AI disimpan ke {$path}");

        return self::SUCCESS;
    }
}
