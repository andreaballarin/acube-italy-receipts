<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Exceptions;

/**
 * Eccezione per errore del server (HTTP 500).
 * È base class per AcubeServiceUnavailableException (503).
 */
class AcubeServerException extends AcubeException {}
