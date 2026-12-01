<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/**
 * Dati di reso completi di uno scontrino di vendita (ReturnDataOutput della spec).
 * Restituito da Receipt::returnData() (GET /v1/mf1/receipts/{receipt_uuid}/return-data).
 */
final class ReturnDataOutput extends Model
{
    /**
     * @param ReturnableReceiptItem[] $items righe con quantità venduta e già resa
     * @param ReturnableSummary[] $summary riepiloghi IVA ancora rendibili
     * @param ReturnablePaymentDetails $paymentDetails importi ancora rendibili per metodo di pagamento
     * @param ?ReturnableLottery $lottery codici lotteria associati allo scontrino originale
     */
    public function __construct(
        /** @var ReturnableReceiptItem[] */
        public array $items,
        /** @var ReturnableSummary[] */
        public array $summary,
        public ReturnablePaymentDetails $paymentDetails,
        public ?ReturnableLottery $lottery = null,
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
            items: array_map(
                static fn (mixed $item): ReturnableReceiptItem => ReturnableReceiptItem::fromArray((array) $item),
                (array) ($data['items'] ?? []),
            ),
            summary: array_map(
                static fn (mixed $item): ReturnableSummary => ReturnableSummary::fromArray((array) $item),
                (array) ($data['summary'] ?? []),
            ),
            paymentDetails: ReturnablePaymentDetails::fromArray((array) ($data['payment_details'] ?? [])),
            lottery: isset($data['lottery']) ? ReturnableLottery::fromArray((array) $data['lottery']) : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'items' => array_map(static fn (ReturnableReceiptItem $i): array => $i->toArray(), $this->items),
            'lottery' => $this->lottery?->toArray(),
            'summary' => array_map(static fn (ReturnableSummary $s): array => $s->toArray(), $this->summary),
            'payment_details' => $this->paymentDetails->toArray(),
        ];
    }
}
