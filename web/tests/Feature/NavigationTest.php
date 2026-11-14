<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_navigation_is_labelled_and_marks_the_current_page(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/import');

        $response->assertSee('aria-label="Navigasi utama"', false);
        $response->assertSee('href="'.route('import.create').'" aria-current="page"', false);
        $response->assertDontSee('href="'.route('dashboard').'" aria-current="page"', false);
        $response->assertDontSee('href="'.route('activities.index').'" aria-current="page"', false);
    }

    public function test_navigation_groups_links_by_purpose_and_has_a_mobile_menu(): void
    {
        $this->actingAs(User::factory()->create())->get('/import')
            ->assertSeeInOrder([
                'Ringkasan', 'Dashboard',
                'Hasil analisis', 'Aktivitas', 'Grup', 'Departemen', 'Karyawan',
                'Data', 'Impor data', 'Analisis AI', 'Ekspor laporan',
                'Keamanan', 'Log keamanan',
            ])
            ->assertSee('<summary', false)
            ->assertSee('Menu');
    }
}
