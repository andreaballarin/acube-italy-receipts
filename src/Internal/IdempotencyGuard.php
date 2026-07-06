<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Internal;

use AndreaBallarin\ACubeItalyReceipts\Exceptions\AcubeDuplicateRequestException;

/**
 * Guardia client-side per rilevare retry accidentali di creazioni critiche (es. Receipt::create()).
 *
 * **Limite importante:** questa guardia protegge solo da duplicati nello STESSO processo.
 * Non sopravvive a riavvii, non protegge tra worker/processi diversi, e non risolve
 * l'ambiguità di fondo di un timeout di rete (impossibile sapere se la richiesta è arrivata).
 *
 * Acube non offre idempotency key server-side, quindi un vero timeout potrebbe ancora
 * causare l'emissione di due documenti fiscali. Usare questa guardia come difesa
 * best-effort da retry accidentali nello stesso processo, non come garanzia fiscale.
 *
 * Esempio di utilizzo:
 * ```php
 * $receipt = Receipt::create(
 *     draft: $draft,
 *     idempotencyKey: 'unique-key-123',
 *     idempotencyWindowSeconds: 60,
 * );
 * // Se si ripete la stessa chiamata entro 60 secondi, solleva AcubeDuplicateRequestException
 * ```
 */
final class IdempotencyGuard
{
    /** @var array<string, float> mappa di idempotency key → timestamp Unix */
    private static array $seen = [];

    /**
     * Verifica se un idempotency key è stato usato di recente.
     * Se sì, solleva AcubeDuplicateRequestException.
     * Se no, registra il key con il timestamp attuale.
     *
     * @param string $key l'idempotency key univoco (es. hash della richiesta)
     * @param int $windowSeconds finestra temporale entro cui considerare duplicati
     *
     * @throws AcubeDuplicateRequestException se il key è stato visto di recente
     */
    public static function check(string $key, int $windowSeconds = 60): void
    {
        $now = microtime(true);

        // Pulisce le entry vecchie (oltre la finestra temporale)
        self::$seen = array_filter(
            self::$seen,
            static fn (float $ts): bool => ($now - $ts) < $windowSeconds,
        );

        // Controlla se il key esiste già
        if (isset(self::$seen[$key])) {
            throw new AcubeDuplicateRequestException(
                "Duplicate Receipt::create() call with idempotency key \"{$key}\" within {$windowSeconds}s window.",
            );
        }

        // Registra il key con il timestamp attuale
        self::$seen[$key] = $now;
    }

    /**
     * Pulisce la cache (utile per test o reset).
     *
     * @internal
     */
    public static function reset(): void
    {
        self::$seen = [];
    }
}
