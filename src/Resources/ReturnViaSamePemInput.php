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
     * @param ?array<int, ReturnPaymentDetail> $paymentDetails ripartizione opzionale del rimborso per metodo di pagamento; se omesso viene ripartito proporzionalmente
     *
     * @throws \InvalidArgumentException se documentNumber è vuoto o paymentDetails contiene elementi non validi
     */
    public function __construct(
        /** @var ReturnItem[] */
        public array $items,
        public string $documentNumber,
        public ?string $additionalText = null,
        /** @var ?ReturnPaymentDetail[] */
        public ?array $paymentDetails = null,
    ) {
        if ($documentNumber === '') {
            throw new \InvalidArgumentException('document_number: value cannot be empty');
        }

        if ($paymentDetails !== null) {
            foreach ($paymentDetails as $paymentDetail) {
                if (!$paymentDetail instanceof ReturnPaymentDetail) {
                    throw new \InvalidArgumentException(
                        'paymentDetails must be an array of ReturnPaymentDetail objects',
                    );
                }
            }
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
        $paymentDetails = null;
        if (isset($data['payment_details'])) {
            $paymentDetails = array_map(
                static fn (mixed $pd): ReturnPaymentDetail
                    => $pd instanceof ReturnPaymentDetail ? $pd : ReturnPaymentDetail::fromArray((array) $pd),
                (array) $data['payment_details'],
            );
        }

        return new self(
            items: array_map(
                static fn (mixed $item): ReturnItem => ReturnItem::fromArray((array) $item),
                (array) $data['items'],
            ),
            documentNumber: (string) $data['document_number'],
            additionalText: isset($data['additional_text']) ? (string) $data['additional_text'] : null,
            paymentDetails: $paymentDetails,
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        $payload = [
            'items' => array_map(static fn (ReturnItem $i): array => $i->toArray(), $this->items),
            'document_number' => $this->documentNumber,
            'additional_text' => $this->additionalText,
        ];

        if ($this->paymentDetails !== null) {
            $payload['payment_details'] = array_map(
                static fn (ReturnPaymentDetail $pd): array => $pd->toArray(),
                $this->paymentDetails,
            );
        }

        return $payload;
    }
}
