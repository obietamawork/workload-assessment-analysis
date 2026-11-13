<?php

namespace App\Services\Ai\Exceptions;

use RuntimeException;

/** Gangguan sementara (koneksi, 408, 429, 5xx): layak dicoba lagi setelah jeda. */
class AiTransientException extends RuntimeException
{
    public function __construct(string $message, public readonly ?int $retryAfter = null)
    {
        parent::__construct($message);
    }
}
