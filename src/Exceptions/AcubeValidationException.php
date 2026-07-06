<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Exceptions;

/** Eccezione per errore di validazione (HTTP 422). */
final class AcubeValidationException extends AcubeException
{
    /**
     * Ritorna le violazioni di validazione (se presenti).
     *
     * @return array<string, string> mappa di campo → messaggio di errore
     */
    public function violations(): array
    {
        return $this->problem->violations ?? [];
    }
}
