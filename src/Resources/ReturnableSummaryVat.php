<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Dettaglio IVA di un blocco riepilogo rendibile (ReturnableSummaryVat della spec). */
final class ReturnableSummaryVat extends Model
{
    /**
     * @param string $vatRate aliquota IVA (es. "22.00")
     * @param string $totalVatAmount imposta IVA ancora rendibile
     */
    public function __construct(
        public string $vatRate,
        public string $totalVatAmount,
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
            vatRate: (string) $data['vat_rate'],
            totalVatAmount: (string) $data['total_vat_amount'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'vat_rate' => $this->vatRate,
            'total_vat_amount' => $this->totalVatAmount,
        ];
    }
}
