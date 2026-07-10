<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Payload per rendere righe emesse da un altro dispositivo (ReturnViaDifferentDeviceInput della spec). */
final class ReturnViaDifferentDeviceInput extends Model
{
    /**
     * @param string $deviceId identificativo del dispositivo che ha emesso il documento originale, 2-11 caratteri
     * @param array<int, ReceiptItem> $items righe da rendere
     * @param string $documentNumber numero del documento originale (es. "0001-0001")
     * @param string $documentDatetime data/ora del documento originale (formato YYYY-MM-DDTHH:MM:SS)
     * @param ?string $lotteryCode codice lotteria del documento originale, se disponibile
     * @param ?string $additionalText testo aggiuntivo (max 3 righe), nullable
     *
     * @throws \InvalidArgumentException se i dati sono invalidi
     */
    public function __construct(
        public string $deviceId,
        /** @var ReceiptItem[] */
        public array $items,
        public string $documentNumber,
        public string $documentDatetime,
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
            items: array_map(
                static fn (mixed $item): ReceiptItem => ReceiptItem::fromArray((array) $item),
                (array) $data['items'],
            ),
            documentNumber: (string) $data['document_number'],
            documentDatetime: (string) $data['document_datetime'],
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
            'items' => array_map(static fn (ReceiptItem $i): array => $i->toArray(), $this->items),
            'document_number' => $this->documentNumber,
            'document_datetime' => $this->documentDatetime,
            'lottery_code' => $this->lotteryCode,
            'additional_text' => $this->additionalText,
        ];
    }
}
