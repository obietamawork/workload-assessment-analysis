<?php

namespace App\Http\Requests;

use App\Enums\ImportMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Batas ukuran file dalam MB untuk ditampilkan (2048 KB → "2", 1536 KB → "1.5").
     * Dipakai aturan, pesan galat, dan halaman, jadi angkanya selalu sama dengan config.
     */
    public static function maxMegabytes(): string
    {
        $megabytes = (int) config('workload.import.max_file_kb') / 1024;

        return rtrim(rtrim(number_format($megabytes, 1, '.', ''), '0'), '.');
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'extensions:xlsx', 'max:'.(int) config('workload.import.max_file_kb')],
            'mode' => ['nullable', Rule::enum(ImportMode::class)],
            // Mengganti semua data tidak bisa dibatalkan, jadi wajib dikonfirmasi.
            'confirm_replace' => ['accepted_if:mode,'.ImportMode::Replace->value],
        ];
    }

    public function mode(): ImportMode
    {
        return ImportMode::tryFrom((string) $this->validated('mode')) ?? ImportMode::Merge;
    }

    public function messages(): array
    {
        $tooLarge = 'Ukuran file maksimal '.self::maxMegabytes().' MB.';

        return [
            'file.required' => 'Pilih file Excel terlebih dahulu.',
            'file.file' => 'Pilih file Excel terlebih dahulu.',
            'file.extensions' => 'File harus berformat .xlsx.',
            'file.max' => $tooLarge,
            'file.uploaded' => $tooLarge,
            'mode.enum' => 'Pilih cara impor yang tersedia.',
            'confirm_replace.accepted_if' => 'Centang konfirmasi bahwa semua data yang ada akan diganti.',
        ];
    }
}
