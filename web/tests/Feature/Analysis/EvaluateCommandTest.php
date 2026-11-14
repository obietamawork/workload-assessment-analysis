<?php

namespace Tests\Feature\Analysis;

use App\Enums\ImportSource;
use App\Services\Import\WorkloadImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\Support\FakeOpenRouter;
use Tests\TestCase;

class EvaluateCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_compares_the_ai_result_with_the_reference_labels(): void
    {
        config(['ai.openrouter.api_key' => 'sk-or-v1-kunci-tes', 'ai.simulate_failure_rate' => 0]);
        Http::preventStrayRequests();
        Sleep::fake();
        Http::fake(['openrouter.ai/*' => FakeOpenRouter::smart()]);
        app(WorkloadImporter::class)->import(database_path('data/workload_assessment_dataset.xlsx'), 'dataset.xlsx', ImportSource::Sample);
        $this->artisan('workload:analyze')->assertSuccessful();

        $this->artisan('workload:evaluate')
            ->expectsOutputToContain('Level cocok dengan label acuan')
            ->expectsOutputToContain('Grup kembar ditemukan utuh')
            ->assertSuccessful();
    }

    public function test_explains_what_to_do_when_nothing_was_analysed(): void
    {
        $this->artisan('workload:evaluate')
            ->expectsOutputToContain('Impor dataset contoh')
            ->assertFailed();
    }
}
