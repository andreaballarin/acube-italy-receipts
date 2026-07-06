<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\ValueObjects;

/**
 * RFC 7807 Problem Details object.
 * Rappresenta il corpo di una risposta di errore da Acube,
 * fornendo informazioni strutturate sul problema riscontrato.
 *
 * @see https://tools.ietf.org/html/rfc7807
 */
final readonly class ProblemDetails
{
    /**
     * @param string $type un URI che identifica il tipo di problema (es. "/errors/422")
     * @param string $title breve descrizione del problema (es. "Unprocessable Content")
     * @param int $status HTTP status code (es. 422, 500, ecc.)
     * @param string $detail descrizione umana del problema specifico
     * @param ?string $instance URI opzionale che identifica questa occorrenza specifica
     * @param array<string, string>|null $violations array di violazioni di validazione (solo su 422)
     */
    public function __construct(
        public string $type,
        public string $title,
        public int $status,
        public string $detail,
        public ?string $instance = null,
        public ?array $violations = null,
    ) {}

    /**
     * Costruisce un ProblemDetails da un array (decodificato da JSON).
     *
     * @param array<string, mixed> $data l'array grezzo dalla risposta API
     *
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            type: (string) ($data['type'] ?? ''),
            title: (string) ($data['title'] ?? ''),
            status: (int) ($data['status'] ?? 0),
            detail: (string) ($data['detail'] ?? ''),
            instance: isset($data['instance']) ? (string) $data['instance'] : null,
            violations: isset($data['violations']) && is_array($data['violations'])
                ? array_map(static fn ($v): string => (string) $v, $data['violations'])
                : null,
        );
    }
}
