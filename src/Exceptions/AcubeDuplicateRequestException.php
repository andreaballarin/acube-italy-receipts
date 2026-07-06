<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Exceptions;

/**
 * Eccezione per tentativo di creazione duplicata rilevato dalla guardia client-side.
 *
 * Indica che uno stesso idempotency key è stato usato più volte entro la finestra
 * temporale consentita, il che suggerisce un retry accidentale.
 *
 * **LIMITE:** questa guardia protegge solo da duplicati nello stesso processo.
 * Non ha garanzie tra processi diversi o dopo un riavvio.
 * Acube non offre idempotency key server-side, quindi un vero timeout di rete
 * potrebbe comunque causare l'emissione di due documenti.
 */
final class AcubeDuplicateRequestException extends \RuntimeException {}
