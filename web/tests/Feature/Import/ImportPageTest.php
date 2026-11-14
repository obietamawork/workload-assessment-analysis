<?php

namespace Tests\Feature\Import;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\SheetRows;
use Tests\Support\XlsxBuilder;
use Tests\TestCase;

class ImportPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function xlsxUpload(array $sheet, string $name = 'aktivitas.xlsx'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, file_get_contents(XlsxBuilder::make($sheet)));
    }

    public function test_import_page_shows_form_and_sample_button(): void
    {
        $this->get('/import')->assertOk()->assertSee('Unggah dan impor')->assertSee('Gunakan dataset contoh</button>', false);
    }

    public function test_valid_upload_is_imported_and_the_file_is_deleted(): void
    {
        Storage::fake('local');

        $this->followingRedirects()
            ->post('/import', ['file' => $this->xlsxUpload(SheetRows::sheet(SheetRows::row()))])
            ->assertSee('Impor berhasil: 1 aktivitas baru, 0 diperbarui, 0 tidak berubah.');

        $this->assertSame(1, Activity::count());
        $this->assertSame([], Storage::disk('local')->allFiles('imports'));
    }

    public function test_sample_button_imports_sixty_activities(): void
    {
        $this->followingRedirects()
            ->post('/import/sample')
            ->assertSee('Impor berhasil: 60 aktivitas baru, 0 diperbarui, 0 tidak berubah.')
            ->assertSee('workload_assessment_dataset.xlsx (contoh)');
    }

    public function test_invalid_rows_show_every_error_and_save_nothing(): void
    {
        $this->followingRedirects()
            ->post('/import', ['file' => $this->xlsxUpload(SheetRows::sheet(
                SheetRows::row(['frequency' => 'harian']),
                SheetRows::row(['activity_id' => 'ACT-0002', 'volume' => '=3+4']),
            ))])
            ->assertSee('Impor dibatalkan. Tidak ada data yang disimpan.')
            ->assertSee('Baris 2: kolom frequency harus daily, weekly, atau monthly')
            ->assertSee('Baris 3: kolom volume (sel H3) berisi rumus. Ganti dengan nilai biasa.');

        $this->assertSame(0, Activity::count());
    }

    public function test_upload_validation_messages(): void
    {
        $this->post('/import', [])->assertSessionHasErrors(['file' => 'Pilih file Excel terlebih dahulu.']);
        $this->post('/import', ['file' => UploadedFile::fake()->create('data.csv', 5)])
            ->assertSessionHasErrors(['file' => 'File harus berformat .xlsx.']);
        $this->post('/import', ['file' => UploadedFile::fake()->create('besar.xlsx', 3000)])
            ->assertSessionHasErrors(['file' => 'Ukuran file maksimal 2 MB.']);
    }

    public function test_upload_size_limit_and_its_message_follow_the_config(): void
    {
        // Satu sumber angka: aturan validasi, pesan galat, dan teks halaman sama-sama membaca config.
        config(['workload.import.max_file_kb' => 1024]);

        $this->post('/import', ['file' => UploadedFile::fake()->create('sedang.xlsx', 1500)])
            ->assertSessionHasErrors(['file' => 'Ukuran file maksimal 1 MB.']);

        $this->get('/import')->assertSee('maksimal 1 MB');
    }

    public function test_html_in_file_names_and_cell_values_is_escaped(): void
    {
        $this->followingRedirects()
            ->post('/import', ['file' => $this->xlsxUpload(
                SheetRows::sheet(SheetRows::row(['frequency' => '<script>alert(1)</script>'])),
                '<img src=x onerror=alert(1)>.xlsx',
            )])
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false);
    }

    public function test_import_requests_are_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/import', [])->assertStatus(302);
        }

        $this->post('/import', [])->assertStatus(429);
    }
}
