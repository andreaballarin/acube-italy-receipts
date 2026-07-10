<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Payload per annullare un documento tramite lo stesso PEM (VoidViaSamePemInput della spec). */
final class VoidViaSamePemInput extends Model
{
    /**
     * @param string $documentNumber numero fiscale del documento originale (es. "0001-0001")
     * @param ?string $additionalText testo aggiuntivo (max 3 righe), nullable
     *
     * @throws \InvalidArgumentException se documentNumber è vuoto
     */
    public function __construct(
        public string $documentNumber,
        public ?string $additionalText = null,
    ) {
        if ($documentNumber === '') {
            throw new \InvalidArgumentException('document_number: value cannot be empty');
        }
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return self
     */
    #[\Override]
    public static function fromArray(array $data): static
    {
        return new self(
            documentNumber: (string) $data['document_number'],
            additionalText: isset($data['additional_text']) ? (string) $data['additional_text'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'document_number' => $this->documentNumber,
            'additional_text' => $this->additionalText,
        ];
    }
}
