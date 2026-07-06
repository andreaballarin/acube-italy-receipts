<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Exceptions;

/**
 * Eccezione per errore di trasporto (rete, timeout, ecc.).
 * Non ha un ProblemDetails perché nessuna risposta è arrivata dal server.
 */
final class AcubeTransportException extends \RuntimeException {}
