<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Exceptions;

use AndreaBallarin\ACubeItalyReceipts\ValueObjects\ProblemDetails;

/**
 * Eccezione per servizio temporaneamente non disponibile (HTTP 503).
 * Incapsula l'header Retry-After (se presente) per guidare il retry logic.
 */
final class AcubeServiceUnavailableException extends AcubeServerException
{
    public function __construct(
        ProblemDetails $problem,
        public readonly ?int $retryAfterSeconds = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($problem, $previous);
    }
}
