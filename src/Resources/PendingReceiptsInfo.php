<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Riepilogo degli scontrini non ancora trasmessi a MF2 (PendingReceiptsInfo della spec). */
final class PendingReceiptsInfo extends Model
{
    /**
     * @param int $count numero di scontrini non ancora trasmessi a MF2
     * @param string $totalAmount somma degli importi degli scontrini non ancora trasmessi a MF2
     */
    public function __construct(
        public int $count,
        public string $totalAmount,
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
            count: (int) $data['count'],
            totalAmount: (string) $data['total_amount'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'count' => $this->count,
            'total_amount' => $this->totalAmount,
        ];
    }
}
