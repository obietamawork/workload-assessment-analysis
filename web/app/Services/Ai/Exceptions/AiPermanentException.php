<?php

namespace App\Services\Ai\Exceptions;

use RuntimeException;

/** Gagal yang tidak akan sembuh dengan dicoba lagi (key salah, kredit habis, model tidak ada). */
final class AiPermanentException extends RuntimeException
{
    public function __construct(string $message, public readonly bool $requestSent = true)
    {
        parent::__construct($message);
    }
}
