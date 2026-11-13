<?php

namespace App\Services\Ai\Exceptions;

use RuntimeException;

/**
 * Gagal yang tidak akan sembuh dengan dicoba lagi.
 * $affectsAllCalls: berlaku untuk semua panggilan berikutnya juga (key salah, kredit habis,
 * model tidak ada), bukan hanya untuk isi permintaan ini (misalnya ditolak moderasi).
 */
final class AiPermanentException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly bool $requestSent = true,
        public readonly bool $affectsAllCalls = true,
    ) {
        parent::__construct($message);
    }
}
