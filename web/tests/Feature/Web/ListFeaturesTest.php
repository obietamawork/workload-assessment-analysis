<?php

namespace Tests\Feature\Web;

use App\Enums\AuditEvent;
use App\Enums\ImportSource;
use App\Models\Activity;
use App\Models\Department;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Import\WorkloadImporter;
use App\Services\Reporting\WorkloadReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Tests\Support\FakeOpenRouter;
use Tests\TestCase;

/**
 * Daftar berskala perusahaan: urutkan per kolom, cari, filter, dan pembagian halaman.
 * Kolom urutan dan nilai filter dari URL tidak dipercaya: yang tidak dikenal diabaikan.
 */
class ListFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ai.openrouter.api_key' => 'sk-or-v1-kunci-tes', 'ai.simulate_failure_rate' => 0]);
        Http::preventStrayRequests();
        Sleep::fake();
        Http::fake(['openrouter.ai/*' => FakeOpenRouter::smart()]);
        app(WorkloadImporter::class)->import(database_path('data/workload_assessment_dataset.xlsx'), 'dataset.xlsx', ImportSource::Sample);
        $this->artisan('workload:analyze')->assertSuccessful();
        $this->user = User::factory()->create();
    }

    private function page(string $url): string
    {
        return $this->actingAs($this->user)->get($url)->assertOk()->getContent();
    }

    /** Isi badan tabel saja, supaya teks di menu atau judul tidak ikut terhitung. */
    private function tableBody(string $html): string
    {
        return Str::between($html, '<tbody', '</tbody>');
    }

    /** @param  list<string>  $texts */
    private function assertInOrder(string $haystack, array $texts): void
    {
        $offset = 0;
        foreach ($texts as $text) {
            $position = strpos($haystack, e($text), $offset);
            $this->assertNotFalse($position, "\"{$text}\" tidak ditemukan pada urutan yang diharapkan.");
            $offset = $position + strlen(e($text));
        }
    }

    public function test_activities_can_be_sorted_by_fte_and_by_saving(): void
    {
        $byFte = Activity::orderByDesc('fte')->orderBy('activity_code')->limit(3)->pluck('name')->all();
        $this->assertInOrder($this->tableBody($this->page(route('activities.index', ['sort' => 'fte', 'dir' => 'desc']))), $byFte);

        $bySaving = Activity::with('analysis')->orderBy('activity_code')->get()
            ->sortByDesc(fn (Activity $a) => $a->estimatedFteSaving() ?? -1)->take(3)->pluck('name')->all();
        $this->assertInOrder($this->tableBody($this->page(route('activities.index', ['sort' => 'saving', 'dir' => 'desc']))), $bySaving);
    }

    public function test_unknown_sort_values_fall_back_to_the_default_order(): void
    {
        $body = $this->tableBody($this->page('/activities?sort=fte;drop%20table&dir=sideways'));

        $this->assertInOrder($body, Activity::orderBy('activity_code')->limit(2)->pluck('name')->all());
    }

    public function test_sort_links_keep_the_current_filters_and_mark_the_sorted_column(): void
    {
        $finance = Department::where('name', 'Finance')->sole();
        $html = $this->page(route('activities.index', ['department' => $finance->id, 'sort' => 'fte', 'dir' => 'desc']));

        preg_match_all('/href="([^"]*sort=saving[^"]*)"/', $html, $links);
        $this->assertNotEmpty($links[1]);
        $this->assertStringContainsString('department='.$finance->id, html_entity_decode($links[1][0]));
        $this->assertStringContainsString('aria-sort="descending"', $html);
    }

    public function test_groups_can_be_searched_filtered_sorted_and_paged(): void
    {
        $groups = app(WorkloadReport::class)->groups();
        $target = $groups->first();

        $body = $this->tableBody($this->page(route('groups.index', ['q' => $target['code']])));
        $this->assertStringContainsString(e($target['name']), $body);
        $this->assertSame(1, substr_count($body, '<tr'));

        $mixed = $groups->where('consistent', false);
        $this->assertSame($mixed->count(), substr_count($this->tableBody($this->page(route('groups.index', ['level' => 'berbeda']))), '<tr'));

        $smallest = $groups->sortBy('fte')->take(2)->pluck('name')->all();
        $this->assertInOrder($this->tableBody($this->page(route('groups.index', ['sort' => 'fte', 'dir' => 'asc']))), $smallest);

        config(['workload.lists.per_page' => 5]);
        $this->assertSame(5, substr_count($this->tableBody($this->page(route('groups.index'))), '<tr'));
        $this->assertStringContainsString('Halaman 2 dari', $this->page(route('groups.index', ['page' => 2])));
    }

    public function test_departments_can_be_sorted(): void
    {
        $this->assertInOrder($this->tableBody($this->page(route('departments.index'))), ['Finance', 'HR', 'Purchasing', 'Sales']);
        $this->assertInOrder($this->tableBody($this->page(route('departments.index', ['sort' => 'fte', 'dir' => 'desc']))), ['Sales', 'Finance', 'Purchasing', 'HR']);
    }

    public function test_employees_can_be_searched_filtered_and_sorted(): void
    {
        $employees = app(WorkloadReport::class)->employees();

        $body = $this->tableBody($this->page(route('employees.index', ['q' => 'fajar'])));
        $this->assertStringContainsString('Fajar', $body);
        $this->assertSame(1, substr_count($body, '<tr'));

        $hr = Department::where('name', 'HR')->sole();
        $body = $this->tableBody($this->page(route('employees.index', ['department' => $hr->id])));
        $this->assertSame($employees->where('department_id', $hr->id)->count(), substr_count($body, '<tr'));
        $this->assertStringNotContainsString('Finance', $body);

        $busiest = $employees->sortByDesc('fte')->take(2)->pluck('name')->all();
        $this->assertInOrder($this->tableBody($this->page(route('employees.index', ['sort' => 'fte', 'dir' => 'desc']))), $busiest);
    }

    public function test_security_log_can_be_filtered_by_event_and_paged(): void
    {
        for ($i = 0; $i < 6; $i++) {
            app(AuditLogger::class)->record(AuditEvent::LoginSucceeded, $this->user);
        }
        config(['workload.lists.per_page' => 5]);

        $this->assertSame(5, substr_count($this->tableBody($this->page(route('security-log.index'))), '<tr'));
        $this->assertStringContainsString('Halaman 2 dari', $this->page(route('security-log.index', ['page' => 2])));

        $body = $this->tableBody($this->page(route('security-log.index', ['event' => AuditEvent::ImportSucceeded->value])));
        $this->assertStringContainsString('Impor berhasil', $body);
        $this->assertStringNotContainsString('Berhasil masuk', $body);
    }

    public function test_an_oversized_page_number_shows_the_last_page_instead_of_an_error(): void
    {
        foreach (['9223372036854775807', '99999999999999999999'] as $page) {
            $this->assertStringContainsString('Halaman 3 dari 3', $this->page(route('activities.index', ['page' => $page])));
            $this->assertStringContainsString('Fajar', $this->page(route('employees.index', ['page' => $page])));
            $this->assertStringContainsString('<tbody', $this->page(route('groups.index', ['page' => $page])));
            $this->assertStringContainsString('<tbody', $this->page(route('security-log.index', ['page' => $page])));
        }
    }

    public function test_search_terms_are_escaped_on_every_list(): void
    {
        foreach (['groups.index', 'employees.index', 'activities.index'] as $route) {
            $this->actingAs($this->user)->get(route($route, ['q' => '<script>alert(3)</script>']))
                ->assertOk()
                ->assertDontSee('<script>alert(3)</script>', false);
        }
    }
}
