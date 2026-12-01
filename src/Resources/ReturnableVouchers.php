<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Importo e numero di buoni ancora rendibili (ReturnableVouchers della spec). */
final class ReturnableVouchers extends Model
{
    /**
     * @param string $amount importo pagato con buoni ancora rendibile
     * @param int $count numero di buoni ancora rendibili
     */
    public function __construct(
        public string $amount,
        public int $count,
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
            amount: (string) $data['amount'],
            count: (int) $data['count'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'amount' => $this->amount,
            'count' => $this->count,
        ];
    }
}
