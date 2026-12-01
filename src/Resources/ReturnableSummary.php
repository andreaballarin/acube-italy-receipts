<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\NaturaType;

/** Riepilogo IVA ancora rendibile di uno scontrino di vendita (ReturnableSummary della spec). */
final class ReturnableSummary extends Model
{
    /**
     * @param string $totalTaxableAmount imponibile ancora rendibile
     * @param ?ReturnableSummaryVat $vat dettaglio aliquota/imposta IVA
     * @param ?NaturaType $nature codice natura esenzione IVA
     * @param bool $simplifiedVatAllocation ventilazione IVA semplificata
     * @param string $uncollectedGoodsSales corrispettivo non riscosso cessione beni
     * @param string $uncollectedServices corrispettivo non riscosso prestazione servizi
     * @param string $uncollectedInvoices corrispettivo non riscosso fatture
     * @param string $uncollectedDcrSsn corrispettivo non riscosso DCR SSN
     * @param string $uncollectedComplimentary corrispettivo non riscosso omaggi
     * @param ?string $atecoCode codice ATECO
     * @param bool $mealVouchersInvoicedToIssuer se il riepilogo ha RifNormativo "TICKET"
     */
    public function __construct(
        public string $totalTaxableAmount,
        public ?ReturnableSummaryVat $vat = null,
        public ?NaturaType $nature = null,
        public bool $simplifiedVatAllocation = false,
        public string $uncollectedGoodsSales = '0',
        public string $uncollectedServices = '0',
        public string $uncollectedInvoices = '0',
        public string $uncollectedDcrSsn = '0',
        public string $uncollectedComplimentary = '0',
        public ?string $atecoCode = null,
        public bool $mealVouchersInvoicedToIssuer = false,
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
            totalTaxableAmount: (string) $data['total_taxable_amount'],
            vat: isset($data['vat']) ? ReturnableSummaryVat::fromArray((array) $data['vat']) : null,
            nature: isset($data['nature']) ? NaturaType::from((string) $data['nature']) : null,
            simplifiedVatAllocation: (bool) ($data['simplified_vat_allocation'] ?? false),
            uncollectedGoodsSales: (string) ($data['uncollected_goods_sales'] ?? '0'),
            uncollectedServices: (string) ($data['uncollected_services'] ?? '0'),
            uncollectedInvoices: (string) ($data['uncollected_invoices'] ?? '0'),
            uncollectedDcrSsn: (string) ($data['uncollected_dcr_ssn'] ?? '0'),
            uncollectedComplimentary: (string) ($data['uncollected_complimentary'] ?? '0'),
            atecoCode: isset($data['ateco_code']) ? (string) $data['ateco_code'] : null,
            mealVouchersInvoicedToIssuer: (bool) ($data['meal_vouchers_invoiced_to_issuer'] ?? false),
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'vat' => $this->vat?->toArray(),
            'nature' => $this->nature?->value,
            'simplified_vat_allocation' => $this->simplifiedVatAllocation,
            'total_taxable_amount' => $this->totalTaxableAmount,
            'uncollected_goods_sales' => $this->uncollectedGoodsSales,
            'uncollected_services' => $this->uncollectedServices,
            'uncollected_invoices' => $this->uncollectedInvoices,
            'uncollected_dcr_ssn' => $this->uncollectedDcrSsn,
            'uncollected_complimentary' => $this->uncollectedComplimentary,
            'ateco_code' => $this->atecoCode,
            'meal_vouchers_invoiced_to_issuer' => $this->mealVouchersInvoicedToIssuer,
        ];
    }
}
