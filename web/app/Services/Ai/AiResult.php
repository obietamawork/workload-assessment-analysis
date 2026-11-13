<?php

namespace App\Services\Ai;

/** Jawaban AI yang sudah lolos validasi, dari API atau dari cache. */
final readonly class AiResult
{
    /** @param  array<mixed>  $data */
    public function __construct(
        public array $data,
        public string $source,
        public int $apiCalls,
        public string $model,
        public string $promptVersion,
    ) {}

    public function fromCache(): bool
    {
        return $this->source === 'cache';
    }
}
