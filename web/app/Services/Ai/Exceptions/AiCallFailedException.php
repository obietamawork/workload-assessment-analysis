<?php

namespace App\Services\Ai\Exceptions;

use RuntimeException;

/**
 * Panggilan AI gagal setelah semua percobaan. Pesannya aman ditampilkan ke pengguna.
 * $permanent berarti mencoba lagi pasti sia-sia (key salah, kredit habis, model tidak ada).
 */
final class AiCallFailedException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $apiCalls = 0,
        public readonly bool $permanent = false,
    ) {
        parent::__construct($message);
    }
}
