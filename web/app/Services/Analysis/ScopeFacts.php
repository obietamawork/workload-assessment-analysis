<?php

namespace App\Services\Analysis;

use App\Enums\ConclusionScope;

/** Fakta satu lingkup kesimpulan (perusahaan, departemen, atau karyawan), siap dikirim ke AI. */
final readonly class ScopeFacts
{
    /**
     * @param  array<string, mixed>  $data  yang dikirim ke AI; tanpa nama karyawan
     * @param  list<string>  $allowedCodes  kode yang boleh dipilih AI sebagai prioritas
     */
    public function __construct(
        public ConclusionScope $scope,
        public ?int $id,
        public string $key,
        public string $label,
        public array $data,
        public array $allowedCodes,
        public string $hash,
        public bool $complete,
    ) {}
}
