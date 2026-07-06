<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Internal;

/**
 * Valida UUID nel formato RFC 4122.
 * Acube utilizza UUID v4 per identificare univocamente i documenti.
 */
final class UuidValidator
{
    /**
     * Valida un UUID nel formato RFC 4122.
     *
     * Accetta entrambi i formati:
     * - Con trattini: 550e8400-e29b-41d4-a716-446655440000
     * - Senza trattini: 550e8400e29b41d4a716446655440000
     *
     * @param string $uuid il valore da validare
     * @param string $fieldName nome del campo per messaggi di errore (default "uuid")
     *
     * @throws \InvalidArgumentException se il formato è invalido
     */
    public static function assertValid(string $uuid, string $fieldName = 'uuid'): void
    {
        $pattern = '/^[0-9a-f]{8}-?[0-9a-f]{4}-?[0-9a-f]{4}-?[0-9a-f]{4}-?[0-9a-f]{12}$/i';

        if (!preg_match($pattern, $uuid)) {
            throw new \InvalidArgumentException(
                "{$fieldName}: invalid UUID format, got '{$uuid}'",
            );
        }
    }

    /**
     * Normalizza un UUID al formato con trattini (RFC 4122 standard).
     *
     * @param string $uuid UUID con o senza trattini
     *
     * @throws \InvalidArgumentException se il formato è invalido
     *
     * @return string UUID nel formato 550e8400-e29b-41d4-a716-446655440000
     */
    public static function normalize(string $uuid): string
    {
        self::assertValid($uuid);

        // Se già contiene trattini, ritorna così com'è
        if (str_contains($uuid, '-')) {
            return $uuid;
        }

        // Altrimenti aggiunge i trattini
        return substr($uuid, 0, 8) . '-' .
               substr($uuid, 8, 4) . '-' .
               substr($uuid, 12, 4) . '-' .
               substr($uuid, 16, 4) . '-' .
               substr($uuid, 20, 12);
    }
}
