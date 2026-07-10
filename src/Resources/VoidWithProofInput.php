<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\ReceiptProofType;

/** Payload per annullare un documento tramite prova d'acquisto (VoidWithProofInput della spec). */
final class VoidWithProofInput extends Model
{
    /**
     * @param array<int, ReceiptItem> $items righe del documento da annullare
     * @param ReceiptProofType $proof tipo di prova d'acquisto (POS, VR o ND)
     * @param string $documentDatetime data/ora della prova d'acquisto (formato YYYY-MM-DDTHH:MM:SS)
     * @param ?string $additionalText testo aggiuntivo (max 3 righe), nullable
     *
     * @throws \InvalidArgumentException se documentDatetime è vuoto
     */
    public function __construct(
        /** @var ReceiptItem[] */
        public array $items,
        public ReceiptProofType $proof,
        public string $documentDatetime,
        public ?string $additionalText = null,
    ) {
        if ($documentDatetime === '') {
            throw new \InvalidArgumentException('document_datetime: value cannot be empty');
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
                static fn (mixed $item): ReceiptItem => ReceiptItem::fromArray((array) $item),
                (array) $data['items'],
            ),
            proof: ReceiptProofType::from((string) $data['proof']),
            documentDatetime: (string) $data['document_datetime'],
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
            'items' => array_map(static fn (ReceiptItem $i): array => $i->toArray(), $this->items),
            'proof' => $this->proof->value,
            'document_datetime' => $this->documentDatetime,
            'additional_text' => $this->additionalText,
        ];
    }
}
