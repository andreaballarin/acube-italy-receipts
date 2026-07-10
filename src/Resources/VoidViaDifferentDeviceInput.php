<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Payload per annullare un documento emesso da un altro dispositivo (VoidViaDifferentDeviceInput della spec). */
final class VoidViaDifferentDeviceInput extends Model
{
    /**
     * @param string $deviceId identificativo del dispositivo che ha emesso il documento originale, 2-11 caratteri
     * @param string $documentNumber numero del documento originale (es. "0001-0001")
     * @param string $documentDatetime data/ora del documento originale (formato YYYY-MM-DDTHH:MM:SS)
     * @param array<int, ReceiptItem> $items righe del documento da annullare
     * @param ?string $lotteryCode codice lotteria del documento originale, se disponibile
     * @param ?string $additionalText testo aggiuntivo (max 3 righe), nullable
     *
     * @throws \InvalidArgumentException se i dati sono invalidi
     */
    public function __construct(
        public string $deviceId,
        public string $documentNumber,
        public string $documentDatetime,
        /** @var ReceiptItem[] */
        public array $items,
        public ?string $lotteryCode = null,
        public ?string $additionalText = null,
    ) {
        $deviceIdLen = strlen($deviceId);
        if ($deviceIdLen < 2 || $deviceIdLen > 11) {
            throw new \InvalidArgumentException('device_id: must be between 2 and 11 characters');
        }
        if ($documentNumber === '') {
            throw new \InvalidArgumentException('document_number: value cannot be empty');
        }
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
            deviceId: (string) $data['device_id'],
            documentNumber: (string) $data['document_number'],
            documentDatetime: (string) $data['document_datetime'],
            items: array_map(
                static fn (mixed $item): ReceiptItem => ReceiptItem::fromArray((array) $item),
                (array) $data['items'],
            ),
            lotteryCode: isset($data['lottery_code']) ? (string) $data['lottery_code'] : null,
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
            'device_id' => $this->deviceId,
            'document_number' => $this->documentNumber,
            'document_datetime' => $this->documentDatetime,
            'items' => array_map(static fn (ReceiptItem $i): array => $i->toArray(), $this->items),
            'lottery_code' => $this->lotteryCode,
            'additional_text' => $this->additionalText,
        ];
    }
}
