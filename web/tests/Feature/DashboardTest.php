<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_dashboard_links_to_the_import_page(): void
    {
        $this->actingAs(User::factory()->create())->get('/')
            ->assertSee('Belum ada data. Impor file Excel terlebih dahulu.')
            ->assertSee('href="'.route('import.create').'"', false);
    }

    public function test_dashboard_summarises_imported_data(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/import/sample');

        $this->get('/')
            ->assertDontSee('Belum ada data.')
            ->assertSee('60')
            ->assertSee('16.7836')
            ->assertSee('Lihat aktivitas');
    }
}
