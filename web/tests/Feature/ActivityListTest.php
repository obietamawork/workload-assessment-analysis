<?php

namespace Tests\Feature;

use App\Enums\ImportSource;
use App\Models\User;
use App\Services\Import\WorkloadImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\SheetRows;
use Tests\Support\XlsxBuilder;
use Tests\TestCase;

class ActivityListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_lists_activities_with_fte_and_total(): void
    {
        app(WorkloadImporter::class)->import(database_path('data/workload_assessment_dataset.xlsx'), 'contoh.xlsx', ImportSource::Sample);

        $this->get('/activities')->assertOk()
            ->assertSee('ACT-0001')->assertSee('Fajar')->assertSee('Finance')
            ->assertSee('Harian')->assertSee('0.1458')->assertSee('16.7836');
    }

    public function test_empty_state_links_to_import(): void
    {
        $this->get('/activities')
            ->assertSee('Belum ada aktivitas. Impor file Excel terlebih dahulu.')
            ->assertSee('href="'.route('import.create').'"', false);
    }

    public function test_activity_text_is_shown_as_text_not_html(): void
    {
        $path = XlsxBuilder::make(SheetRows::sheet(SheetRows::row(['activity_name' => '<script>alert(1)</script>'])));
        app(WorkloadImporter::class)->import($path, 'x.xlsx', ImportSource::Upload);

        $this->get('/activities')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }
}
