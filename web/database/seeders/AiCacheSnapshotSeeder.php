<?php

namespace Database\Seeders;

use App\Models\AiCacheEntry;
use Illuminate\Database\Seeder;

/**
 * Memuat jawaban AI dari run asli (database/data/ai-cache-snapshot.json) ke cache, supaya
 * pengguna tanpa API key tetap bisa melihat hasil AI: setelah impor dataset contoh dan klik
 * "Jalankan analisis AI", semua jawaban diambil dari cache tanpa biaya.
 */
class AiCacheSnapshotSeeder extends Seeder
{
    public function __construct(private readonly ?string $path = null) {}

    public function run(): void
    {
        $path = $this->path ?? database_path('data/ai-cache-snapshot.json');
        $snapshot = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        if (! is_array($snapshot) || ! is_string($snapshot['model'] ?? null) || ! is_array($snapshot['entries'] ?? null)) {
            return;
        }

        foreach ($snapshot['entries'] as $entry) {
            // Isi file juga tidak dipercaya: hanya entri yang bentuknya benar yang dimuat,
            // dan AiGateway tetap memvalidasi ulang setiap jawaban sebelum dipakai.
            if (! $this->wellFormed($entry)) {
                continue;
            }

            AiCacheEntry::updateOrCreate(['cache_key' => $entry['cache_key']], [
                'stage' => $entry['stage'],
                'model' => $snapshot['model'],
                'prompt_version' => $entry['prompt_version'],
                'response' => json_encode($entry['response'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'prompt_tokens' => is_int($entry['prompt_tokens'] ?? null) ? $entry['prompt_tokens'] : null,
                'completion_tokens' => is_int($entry['completion_tokens'] ?? null) ? $entry['completion_tokens'] : null,
            ]);
        }
    }

    private function wellFormed(mixed $entry): bool
    {
        return is_array($entry)
            && is_string($entry['cache_key'] ?? null) && preg_match('/^[0-9a-f]{64}$/', $entry['cache_key'])
            && in_array($entry['stage'] ?? null, ['grouping', 'analysis', 'conclusion'], true)
            && is_string($entry['prompt_version'] ?? null) && preg_match('/^[0-9a-f]{12}$/', $entry['prompt_version'])
            && is_array($entry['response'] ?? null);
    }
}
