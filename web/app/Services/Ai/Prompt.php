<?php

namespace App\Services\Ai;

use InvalidArgumentException;
use RuntimeException;

/**
 * Instruksi untuk AI (file .md) beserta "formulir" jawabannya (JSON Schema).
 *
 * Versi diambil dari isi keduanya, jadi perubahan sekecil apa pun menghasilkan versi baru
 * dan jawaban lama di cache otomatis tidak dipakai lagi. Akhir baris diseragamkan dulu
 * supaya versinya sama di Windows, Mac, dan Linux.
 */
final readonly class Prompt
{
    /** @param  array<string, mixed>  $schema */
    public function __construct(
        public string $name,
        public string $instructions,
        public array $schema,
        public string $version,
    ) {}

    public static function load(string $name, ?string $directory = null): self
    {
        if (! preg_match('/^[a-z_]+$/', $name)) {
            throw new InvalidArgumentException("Nama prompt tidak valid: {$name}");
        }

        $directory ??= resource_path('prompts');
        $instructions = self::read("{$directory}/{$name}.md");
        $schemaJson = self::read("{$directory}/schemas/{$name}.json");

        return new self(
            $name,
            $instructions,
            json_decode($schemaJson, true, flags: JSON_THROW_ON_ERROR),
            substr(hash('sha256', $instructions."\n".$schemaJson), 0, 12),
        );
    }

    private static function read(string $path): string
    {
        $content = is_file($path) ? file_get_contents($path) : false;

        if ($content === false) {
            throw new RuntimeException("File prompt tidak ditemukan: {$path}");
        }

        return str_replace("\r\n", "\n", $content);
    }
}
