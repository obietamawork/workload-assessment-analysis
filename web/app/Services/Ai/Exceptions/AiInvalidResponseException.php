<?php

namespace App\Services\Ai\Exceptions;

use RuntimeException;

/** Jawaban AI tidak bisa dibaca (kosong, terpotong, atau bukan JSON). */
final class AiInvalidResponseException extends RuntimeException
{
    public function __construct(string $message, public readonly string $raw = '')
    {
        parent::__construct($message);
    }
}
