<?php

namespace Tests\Feature\Web;

use App\Enums\AuditEvent;
use App\Enums\ImportSource;
use App\Models\Activity;
use App\Models\Department;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Import\WorkloadImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\Support\FakeOpenRouter;
use Tests\TestCase;

class PagesTest extends TestCase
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

    private function act0001(): Activity
    {
        return Activity::with(['group', 'analysis', 'employee.department'])->where('activity_code', 'ACT-0001')->sole();
    }

    public function test_every_list_page_loads(): void
    {
        foreach (['dashboard', 'activities.index', 'groups.index', 'departments.index', 'employees.index', 'export.index', 'security-log.index'] as $route) {
            $this->actingAs($this->user)->get(route($route))->assertOk();
        }
    }

    public function test_activity_detail_shows_numbers_and_the_ai_assessment(): void
    {
        $activity = $this->act0001();

        $this->actingAs($this->user)->get(route('activities.show', 'ACT-0001'))
            ->assertOk()
            ->assertSee($activity->name)
            ->assertSee('0.1458')
            ->assertSee($activity->group->name)
            ->assertSee($activity->analysis->reason)
            ->assertSee($activity->analysis->prompt_version);
    }

    public function test_group_department_and_employee_details_show_members_numbers_and_conclusions(): void
    {
        $activity = $this->act0001();
        $finance = Department::where('name', 'Finance')->sole();

        $this->actingAs($this->user)->get(route('groups.show', $activity->group->code))
            ->assertOk()
            ->assertSee('ACT-0001');

        $this->actingAs($this->user)->get(route('departments.show', $finance))
            ->assertOk()
            ->assertSee('4.1900')
            ->assertSee('Potensi otomasi terbesar');

        $this->actingAs($this->user)->get(route('employees.show', 'EMP-001'))
            ->assertOk()
            ->assertSee('0.8458')
            ->assertSee('Potensi otomasi terbesar');
    }

    public function test_unknown_codes_return_404(): void
    {
        $this->actingAs($this->user)->get('/activities/ACT-9999')->assertNotFound();
        $this->actingAs($this->user)->get('/groups/tidak_ada')->assertNotFound();
        $this->actingAs($this->user)->get('/departments/999999')->assertNotFound();
        $this->actingAs($this->user)->get('/employees/EMP-999')->assertNotFound();
    }

    public function test_activity_filters_and_search(): void
    {
        $finance = Department::where('name', 'Finance')->sole();

        $this->actingAs($this->user)->get(route('activities.index', ['department' => $finance->id]))
            ->assertOk()
            ->assertSee('ACT-0001')
            ->assertDontSee('ACT-0016');

        $this->actingAs($this->user)->get(route('activities.index', ['q' => 'invoice']))
            ->assertOk()
            ->assertSee('ACT-0001')
            ->assertDontSee('ACT-0060');

        $this->actingAs($this->user)->get(route('activities.index', ['q' => '<script>alert(9)</script>', 'level' => 'bukan-level', 'group' => str_repeat('x', 300)]))
            ->assertOk()
            ->assertDontSee('<script>alert(9)</script>', false);
    }

    public function test_a_conclusion_with_outdated_numbers_is_labelled(): void
    {
        Activity::where('activity_code', 'ACT-0001')->update(['volume' => 70, 'annual_minutes' => 175000, 'fte' => 175000 / 120000]);

        $this->actingAs($this->user)->get(route('employees.show', 'EMP-001'))->assertSee('perlu diperbarui');
        $this->actingAs($this->user)->get(route('dashboard'))->assertSee('perlu diperbarui');
    }

    public function test_ai_text_on_detail_pages_is_escaped(): void
    {
        $this->act0001()->analysis->update(['reason' => 'Alasan <script>alert(5)</script> palsu.']);

        $this->actingAs($this->user)->get(route('activities.show', 'ACT-0001'))
            ->assertDontSee('<script>alert(5)</script>', false)
            ->assertSee('&lt;script&gt;alert(5)&lt;/script&gt;', false);
    }

    public function test_dashboard_chart_data_comes_from_the_program(): void
    {
        $this->actingAs($this->user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-chart', false)
            ->assertSee('Finance')
            ->assertSee('4.19');
    }

    public function test_failed_activities_do_not_show_a_level(): void
    {
        $this->act0001()->analysis->update(['status' => 'failed', 'error' => 'Gagal uji.']);

        $this->actingAs($this->user)->get(route('activities.show', 'ACT-0001'))
            ->assertSee('Gagal uji.')
            ->assertDontSee('Penghematan FTE');
    }

    public function test_security_log_lists_events(): void
    {
        app(AuditLogger::class)->record(AuditEvent::LoginSucceeded, $this->user);

        $this->actingAs($this->user)->get(route('security-log.index'))
            ->assertOk()
            ->assertSee('Login berhasil');
    }
}
