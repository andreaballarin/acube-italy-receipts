<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Exceptions;

use AndreaBallarin\ACubeItalyReceipts\ValueObjects\ProblemDetails;

/**
 * Base astratta per tutte le eccezioni Acube.
 * Contiene il dettaglio strutturato dell'errore API (RFC 7807 Problem Details).
 */
abstract class AcubeException extends \RuntimeException
{
    public function __construct(
        public readonly ProblemDetails $problem,
        ?\Throwable $previous = null,
    ) {
        // Message è il detail (descrizione umana), o il title come fallback
        $message = $this->problem->detail !== '' ? $this->problem->detail : $this->problem->title;
        parent::__construct($message, $this->problem->status, $previous);
    }
}
