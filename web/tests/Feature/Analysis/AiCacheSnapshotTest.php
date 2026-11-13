<?php

namespace Tests\Feature\Analysis;

use App\Enums\AnalysisStatus;
use App\Enums\ImportSource;
use App\Enums\RunStatus;
use App\Models\ActivityAnalysis;
use App\Models\AiCacheEntry;
use App\Models\AnalysisRun;
use App\Services\Ai\Prompt;
use App\Services\Import\WorkloadImporter;
use Database\Seeders\AiCacheSnapshotSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class AiCacheSnapshotTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_reviewer_without_an_api_key_still_sees_the_real_ai_results(): void
    {
        // Resep 7.17: jawaban AI dari run asli disertakan, jadi penguji tidak butuh API key.
        config(['ai.openrouter.api_key' => null, 'ai.simulate_failure_rate' => 0]);
        Http::preventStrayRequests();
        Sleep::fake();

        $this->seed(AiCacheSnapshotSeeder::class);
        app(WorkloadImporter::class)->import(database_path('data/workload_assessment_dataset.xlsx'), 'dataset.xlsx', ImportSource::Sample);
        $this->artisan('workload:analyze')->assertSuccessful();

        $run = AnalysisRun::sole();
        $this->assertSame(RunStatus::Succeeded, $run->status, (string) $run->message);
        $this->assertSame(0, $run->api_calls);
        $this->assertSame(60, ActivityAnalysis::where('status', AnalysisStatus::Success)->count());
    }

    public function test_the_export_command_keeps_only_entries_for_the_current_prompts(): void
    {
        $current = Prompt::load('analysis')->version;
        $base = ['stage' => 'analysis', 'model' => config('ai.openrouter.model'), 'response' => '{"assessments":[]}'];
        AiCacheEntry::create($base + ['cache_key' => str_repeat('a', 64), 'prompt_version' => $current]);
        AiCacheEntry::create($base + ['cache_key' => str_repeat('b', 64), 'prompt_version' => 'versi0lama00']);
        $path = sys_get_temp_dir().'/snapshot-'.uniqid().'.json';

        try {
            $this->artisan('workload:export-ai-cache', ['--path' => $path])->assertSuccessful();
            $snapshot = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        } finally {
            @unlink($path);
        }

        $this->assertSame([str_repeat('a', 64)], array_column($snapshot['entries'], 'cache_key'));
        $this->assertSame(['assessments' => []], $snapshot['entries'][0]['response']);
        $this->assertSame($current, $snapshot['prompt_versions']['analysis']);
    }

    public function test_the_seeder_skips_malformed_entries(): void
    {
        $path = sys_get_temp_dir().'/snapshot-'.uniqid().'.json';
        file_put_contents($path, json_encode(['model' => 'm', 'entries' => [
            ['cache_key' => str_repeat('c', 64), 'stage' => 'analysis', 'prompt_version' => 'abcdef123456', 'response' => ['ok' => true]],
            ['cache_key' => 'bukan-hash', 'stage' => 'analysis', 'prompt_version' => 'abcdef123456', 'response' => ['ok' => true]],
            ['stage' => 'analysis'],
        ]]));

        try {
            (new AiCacheSnapshotSeeder($path))->run();
        } finally {
            @unlink($path);
        }

        $this->assertSame([str_repeat('c', 64)], AiCacheEntry::pluck('cache_key')->all());
    }
}
