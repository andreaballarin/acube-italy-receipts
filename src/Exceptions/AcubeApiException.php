<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Exceptions;

/** Eccezione fallback per errori API non mappati (es. HTTP 400 generico). */
final class AcubeApiException extends AcubeException {}
