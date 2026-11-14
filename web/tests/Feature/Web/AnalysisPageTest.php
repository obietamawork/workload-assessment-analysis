<?php

namespace Tests\Feature\Web;

use App\Enums\ImportSource;
use App\Models\User;
use App\Services\Analysis\AnalysisRunStarter;
use App\Services\Import\WorkloadImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Tests\Support\FakeOpenRouter;
use Tests\TestCase;

/** Halaman "Analisis AI": cara kerja, status run terakhir, riwayat, dan tombol untuk menjalankan. */
class AnalysisPageTest extends TestCase
{
    use RefreshDatabase;

    private function importAndAnalyse(): void
    {
        config(['ai.openrouter.api_key' => 'sk-or-v1-kunci-tes', 'ai.simulate_failure_rate' => 0]);
        Http::preventStrayRequests();
        Sleep::fake();
        Http::fake(['openrouter.ai/*' => FakeOpenRouter::smart()]);
        app(WorkloadImporter::class)->import(database_path('data/workload_assessment_dataset.xlsx'), 'dataset.xlsx', ImportSource::Sample);
        $this->artisan('workload:analyze')->assertSuccessful();
    }

    public function test_page_explains_the_stages_and_shows_status_history_and_the_start_button(): void
    {
        $this->importAndAnalyse();

        $this->actingAs(User::factory()->create())->get(route('analysis.index'))
            ->assertOk()
            ->assertSee('Cara kerja analisis')
            ->assertSee('Mengelompokkan aktivitas serupa')
            ->assertSee('Riwayat analisis')
            ->assertSee('Selesai</td>', false)
            ->assertSee('60 / 60')
            ->assertSee('data-analysis-panel', false)
            ->assertSee('Jalankan analisis AI');
    }

    public function test_page_without_data_points_to_the_import_page(): void
    {
        $this->actingAs(User::factory()->create())->get(route('analysis.index'))
            ->assertOk()
            ->assertSee('Belum ada aktivitas. Impor file Excel terlebih dahulu.')
            ->assertSee('href="'.route('import.create').'"', false);
    }

    public function test_starting_from_the_analysis_page_returns_to_it(): void
    {
        Queue::fake();
        app(WorkloadImporter::class)->import(database_path('data/workload_assessment_dataset.xlsx'), 'dataset.xlsx', ImportSource::Sample);

        $this->actingAs(User::factory()->create())->post(route('analysis.start'), ['from' => 'analysis'])
            ->assertRedirect(route('analysis.index'))
            ->assertSessionHas('status');
    }

    public function test_starting_while_an_import_holds_the_lock_shows_a_friendly_error(): void
    {
        Queue::fake();
        Sleep::fake(syncWithCarbon: true);
        app(WorkloadImporter::class)->import(database_path('data/workload_assessment_dataset.xlsx'), 'dataset.xlsx', ImportSource::Sample);
        $lock = Cache::lock(AnalysisRunStarter::LOCK, 60);
        $lock->get();

        $this->actingAs(User::factory()->create())->post(route('analysis.start'), ['from' => 'analysis'])
            ->assertRedirect(route('analysis.index'))
            ->assertSessionHas('error', 'Sistem sedang memproses impor data. Coba lagi sebentar lagi.');

        $lock->release();
    }

    public function test_an_unknown_return_target_goes_to_the_dashboard(): void
    {
        Queue::fake();
        app(WorkloadImporter::class)->import(database_path('data/workload_assessment_dataset.xlsx'), 'dataset.xlsx', ImportSource::Sample);

        $this->actingAs(User::factory()->create())->post(route('analysis.start'), ['from' => 'https://contoh-jahat.test'])
            ->assertRedirect(route('dashboard'));
    }
}
