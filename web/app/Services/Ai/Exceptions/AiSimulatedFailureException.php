<?php

namespace App\Services\Ai\Exceptions;

/** Kegagalan pura-pura dari mode simulasi (AI_SIMULATE_FAILURE_RATE); tidak ada permintaan yang dikirim. */
final class AiSimulatedFailureException extends AiTransientException {}
