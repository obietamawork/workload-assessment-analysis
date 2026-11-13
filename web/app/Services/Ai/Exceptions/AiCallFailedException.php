<?php

namespace App\Services\Ai\Exceptions;

use RuntimeException;

/** Panggilan AI gagal setelah semua percobaan. Pesannya aman ditampilkan ke pengguna. */
final class AiCallFailedException extends RuntimeException
{
    public function __construct(string $message, public readonly int $apiCalls = 0)
    {
        parent::__construct($message);
    }
}
