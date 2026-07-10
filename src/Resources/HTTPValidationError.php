<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Corpo di errore 422 in stile FastAPI, con una o più voci di validazione (HTTPValidationError della spec). */
final class HTTPValidationError extends Model
{
    /**
     * @param array<int, ValidationError> $detail elenco degli errori di validazione
     */
    public function __construct(
        /** @var ValidationError[] */
        public array $detail = [],
    ) {}

    /**
     * @param array<string, mixed> $data
     *
     * @return self
     */
    #[\Override]
    public static function fromArray(array $data): static
    {
        return new self(
            detail: array_map(
                static fn (mixed $d): ValidationError => ValidationError::fromArray((array) $d),
                (array) ($data['detail'] ?? []),
            ),
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'detail' => array_map(static fn (ValidationError $d): array => $d->toArray(), $this->detail),
        ];
    }
}
