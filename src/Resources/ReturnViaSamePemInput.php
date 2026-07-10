<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Payload per rendere righe di uno scontrino tramite lo stesso PEM (ReturnViaSamePemInput della spec). */
final class ReturnViaSamePemInput extends Model
{
    /**
     * @param array<int, ReturnItem> $items righe da rendere
     * @param string $documentNumber numero fiscale del documento originale (es. "0001-0001")
     * @param ?string $additionalText testo aggiuntivo (max 3 righe), nullable
     *
     * @throws \InvalidArgumentException se documentNumber è vuoto
     */
    public function __construct(
        /** @var ReturnItem[] */
        public array $items,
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
            items: array_map(
                static fn (mixed $item): ReturnItem => ReturnItem::fromArray((array) $item),
                (array) $data['items'],
            ),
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
            'items' => array_map(static fn (ReturnItem $i): array => $i->toArray(), $this->items),
            'document_number' => $this->documentNumber,
            'additional_text' => $this->additionalText,
        ];
    }
}
