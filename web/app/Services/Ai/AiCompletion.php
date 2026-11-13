<?php

namespace App\Services\Ai;

/** Satu jawaban mentah dari OpenRouter yang sudah berhasil dibaca sebagai JSON (belum divalidasi). */
final readonly class AiCompletion
{
    /** @param  array<mixed>  $data */
    public function __construct(
        public array $data,
        public string $raw,
        public string $model,
        public ?string $provider,
        public ?int $promptTokens,
        public ?int $completionTokens,
        public int $durationMs,
    ) {}
}
