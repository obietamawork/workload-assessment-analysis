<?php

namespace Tests\Feature\Web;

use App\Enums\ImportSource;
use App\Models\Activity;
use App\Models\User;
use App\Services\Import\WorkloadImporter;
use App\Services\Reporting\PdfReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Sleep;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\FakeOpenRouter;
use Tests\TestCase;

class ExportTest extends TestCase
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
        $this->user = User::factory()->create();
    }

    private function analyse(): void
    {
        $this->artisan('workload:analyze')->assertSuccessful();
    }

    /** @return array<string, mixed> */
    private function downloadResults(): array
    {
        $response = $this->actingAs($this->user)->get(route('export.results'))->assertOk();
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));

        return json_decode($response->streamedContent() ?: $response->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_results_json_matches_the_required_format(): void
    {
        $this->analyse();

        $json = $this->downloadResults();

        $this->assertSame(['activities'], array_keys($json));
        $this->assertCount(60, $json['activities']);
        $this->assertSame(
            ['activity_id', 'automation_level', 'reason', 'recommendation', 'group_id', 'fte', 'estimated_fte_saving', 'status'],
            array_keys($json['activities'][0]),
        );
        $ids = array_column($json['activities'], 'activity_id');
        $sorted = $ids;
        sort($sorted);
        $this->assertSame($sorted, $ids);

        $first = $json['activities'][0];
        $activity = Activity::with(['analysis', 'group'])->where('activity_code', 'ACT-0001')->sole();
        $this->assertSame('ACT-0001', $first['activity_id']);
        $this->assertSame(0.1458, $first['fte']);
        $this->assertSame(round($activity->estimatedFteSaving(), 4), $first['estimated_fte_saving']);
        $this->assertSame($activity->analysis->automation_level->value, $first['automation_level']);
        $this->assertSame($activity->group->code, $first['group_id']);
        $this->assertSame('success', $first['status']);
    }

    public function test_results_json_before_any_analysis_marks_everything_pending(): void
    {
        $first = $this->downloadResults()['activities'][0];

        $this->assertSame('pending', $first['status']);
        $this->assertSame(0.1458, $first['fte']);
        foreach (['automation_level', 'reason', 'recommendation', 'group_id', 'estimated_fte_saving'] as $field) {
            $this->assertNull($first[$field], $field);
        }
    }

    public function test_a_failed_activity_has_no_ai_fields_in_results_json(): void
    {
        $this->analyse();
        Activity::where('activity_code', 'ACT-0001')->sole()->analysis->update(['status' => 'failed', 'error' => 'Gagal uji.']);

        $first = $this->downloadResults()['activities'][0];

        $this->assertSame('failed', $first['status']);
        $this->assertNull($first['automation_level']);
        $this->assertNull($first['estimated_fte_saving']);
    }

    public function test_the_command_writes_results_json_to_storage(): void
    {
        Storage::fake('local');
        $this->analyse();

        $this->artisan('workload:export-results')->assertSuccessful();

        $json = json_decode(Storage::disk('local')->get('exports/results.json'), true);
        $this->assertCount(60, $json['activities']);
    }

    public function test_excel_has_four_sheets_and_neutralises_formula_text(): void
    {
        $this->analyse();
        $formula = '=HYPERLINK("http://contoh.test","klik")';
        Activity::where('activity_code', 'ACT-0001')->update(['name' => $formula]);

        $response = $this->actingAs($this->user)->get(route('export.excel'))->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'export').'.xlsx';
        file_put_contents($path, $response->streamedContent() ?: file_get_contents($response->getFile()->getPathname()));

        try {
            $book = IOFactory::load($path);
            $this->assertSame(['Aktivitas', 'Grup', 'Karyawan', 'Departemen'], $book->getSheetNames());

            // Simpan koordinatnya, bukan objek selnya: PhpSpreadsheet memakai ulang objek sel saat iterasi.
            $sheet = $book->getSheetByName('Aktivitas');
            $coordinate = null;
            foreach ($sheet->getRowIterator(2) as $row) {
                foreach ($row->getCellIterator() as $candidate) {
                    if ($candidate->getValue() === $formula) {
                        $coordinate = $candidate->getCoordinate();
                    }
                }
            }

            $this->assertNotNull($coordinate, 'teks berawalan = tetap tersimpan apa adanya');
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell($coordinate)->getDataType());
            $this->assertTrue($sheet->getStyle($coordinate)->getQuotePrefix(), 'Excel memperlakukannya sebagai teks, bukan rumus');
        } finally {
            @unlink($path);
        }
    }

    public function test_pdf_report_downloads(): void
    {
        $this->analyse();

        $response = $this->actingAs($this->user)->get(route('export.pdf'))->assertOk();

        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_exports_work_before_any_analysis(): void
    {
        $this->actingAs($this->user)->get(route('export.excel'))->assertOk();
        $this->actingAs($this->user)->get(route('export.pdf'))->assertOk();
    }

    public function test_downloads_are_logged_and_rate_limited(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->actingAs($this->user)->get(route('export.results'))->assertOk();
        }

        $this->actingAs($this->user)->get(route('export.results'))->assertStatus(429);
        $this->assertDatabaseHas('audit_logs', ['event' => 'export.downloaded', 'user_id' => $this->user->id]);
    }

    public function test_every_row_of_results_json_follows_the_rules(): void
    {
        $this->analyse();
        Activity::where('activity_code', 'ACT-0002')->sole()->analysis->update(['status' => 'failed', 'error' => 'Gagal uji.']);

        $rows = $this->downloadResults()['activities'];
        $activities = Activity::with(['analysis', 'group'])->get()->keyBy('activity_code');

        $this->assertCount($activities->count(), $rows);
        foreach ($rows as $row) {
            $activity = $activities[$row['activity_id']];
            $this->assertSame(['activity_id', 'automation_level', 'reason', 'recommendation', 'group_id', 'fte', 'estimated_fte_saving', 'status'], array_keys($row));
            $this->assertSame(round($activity->fte, 4), $row['fte'], $row['activity_id']);
            $this->assertContains($row['status'], ['success', 'failed', 'pending']);

            if ($row['status'] === 'success') {
                $this->assertSame(round($activity->estimatedFteSaving(), 4), $row['estimated_fte_saving'], $row['activity_id']);
                $this->assertNotNull($row['automation_level']);
            } else {
                foreach (['automation_level', 'reason', 'recommendation', 'estimated_fte_saving'] as $field) {
                    $this->assertNull($row[$field], "{$row['activity_id']}.{$field}");
                }
            }
        }
        $this->assertSame('failed', collect($rows)->firstWhere('activity_id', 'ACT-0002')['status']);
    }

    public function test_the_pdf_appendix_is_capped_so_large_datasets_fit_in_memory(): void
    {
        $this->analyse();
        config(['workload.export.pdf_max_activities' => 5]);
        $captured = null;
        View::composer('exports.report', function ($view) use (&$captured) {
            $captured = $view->getData();
        });

        $this->actingAs($this->user)->get(route('export.pdf'))->assertOk();

        $this->assertCount(5, $captured['activities']);
        $this->assertSame(60, $captured['activityTotal']);
        $this->assertStringContainsString('5 dari 60 aktivitas', view('exports.report', $captured)->render());
    }

    public function test_the_pdf_is_built_without_remote_access_php_or_javascript(): void
    {
        $options = app(PdfReport::class)->build()->getDomPDF()->getOptions();

        $this->assertFalse($options->getIsRemoteEnabled());
        $this->assertFalse($options->getIsPhpEnabled());
        $this->assertFalse($options->getIsJavascriptEnabled());
        $this->assertSame([realpath(resource_path('views/exports'))], array_map('realpath', (array) $options->getChroot()));
    }

    public function test_text_in_the_pdf_report_is_escaped(): void
    {
        $this->analyse();
        Activity::where('activity_code', 'ACT-0001')->update(['name' => '<img src="http://contoh.test/x.png">']);
        $captured = null;
        View::composer('exports.report', function ($view) use (&$captured) {
            $captured = $view->getData();
        });

        $this->actingAs($this->user)->get(route('export.pdf'))->assertOk();
        $html = view('exports.report', $captured)->render();

        $this->assertStringNotContainsString('<img src="http://contoh.test', $html);
        $this->assertStringContainsString('&lt;img src=', $html);
    }

    public function test_the_download_limit_does_not_block_other_features(): void
    {
        for ($i = 1; $i <= 11; $i++) {
            $this->actingAs($this->user)->get(route('export.results'));
        }

        // Setiap fitur punya penghitung sendiri: unduhan yang habis tidak boleh mengunci tombol analisis.
        $this->actingAs($this->user)->post(route('analysis.start'))->assertRedirect(route('dashboard'));
    }
}
