<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Internal\DecimalAmount;
use AndreaBallarin\ACubeItalyReceipts\Model;

/**
 * Voce di riepilogo per l'Emergency Report (DailyReportEntry della spec).
 * Deve avere esattamente uno tra `vatRateCode` (impostato) e `simplifiedVatAllocation` (true).
 */
final class DailyReportEntry extends Model
{
    /**
     * @param string $partialAmount base imponibile totale soggetta a IVA, 2 decimali
     * @param ?string $vatRateCode aliquota IVA (es. "22.00") o Codice Natura (N1-N6); esclusivo con simplifiedVatAllocation
     * @param ?string $vatAmount importo IVA, valorizzato solo se vatRateCode è un'aliquota IVA
     * @param bool $simplifiedVatAllocation true per Ventilazione IVA; esclusivo con vatRateCode
     * @param ?string $totalReturnedAmount totale resi
     * @param ?string $totalVoidedAmount totale annullamenti
     * @param ?string $totalPrepaidOrVoucherAmount totale acconti/buoni monouso
     * @param ?string $totalUncollectedServices totale non riscosso per servizi
     * @param ?string $totalUncollectedInvoiced totale non riscosso con fattura collegata
     * @param ?string $totalUncollectedDcrToSsn totale non riscosso per Distinta Contabile Riepilogativa SSN
     * @param ?string $totalUncollectedComplimentary totale non riscosso per articoli omaggio
     * @param ?string $atecoCode codice ATECO associato (5-6 cifre, senza separatori)
     *
     * @throws \InvalidArgumentException se i dati sono invalidi
     */
    public function __construct(
        public string $partialAmount,
        public ?string $vatRateCode = null,
        public ?string $vatAmount = null,
        public bool $simplifiedVatAllocation = false,
        public ?string $totalReturnedAmount = null,
        public ?string $totalVoidedAmount = null,
        public ?string $totalPrepaidOrVoucherAmount = null,
        public ?string $totalUncollectedServices = null,
        public ?string $totalUncollectedInvoiced = null,
        public ?string $totalUncollectedDcrToSsn = null,
        public ?string $totalUncollectedComplimentary = null,
        public ?string $atecoCode = null,
    ) {
        $hasVatRateCode = $vatRateCode !== null;
        if ($hasVatRateCode === $simplifiedVatAllocation) {
            throw new \InvalidArgumentException(
                'exactly one of vat_rate_code or simplified_vat_allocation must be set',
            );
        }

        DecimalAmount::assertValid($partialAmount, 'partial_amount', minDecimals: 2, maxDecimals: 2);

        foreach ([
            'vat_amount' => $vatAmount,
            'total_returned_amount' => $totalReturnedAmount,
            'total_voided_amount' => $totalVoidedAmount,
            'total_prepaid_or_voucher_amount' => $totalPrepaidOrVoucherAmount,
            'total_uncollected_services' => $totalUncollectedServices,
            'total_uncollected_invoiced' => $totalUncollectedInvoiced,
            'total_uncollected_dcr_to_ssn' => $totalUncollectedDcrToSsn,
            'total_uncollected_complimentary' => $totalUncollectedComplimentary,
        ] as $field => $value) {
            if ($value !== null) {
                DecimalAmount::assertValid($value, $field, minDecimals: 2, maxDecimals: 2);
            }
        }

        if ($atecoCode !== null && !preg_match('/^\d{5,6}$/', $atecoCode)) {
            throw new \InvalidArgumentException("ateco_code: must be 5 to 6 digits, got '{$atecoCode}'");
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
            partialAmount: (string) $data['partial_amount'],
            vatRateCode: isset($data['vat_rate_code']) ? (string) $data['vat_rate_code'] : null,
            vatAmount: isset($data['vat_amount']) ? (string) $data['vat_amount'] : null,
            simplifiedVatAllocation: (bool) ($data['simplified_vat_allocation'] ?? false),
            totalReturnedAmount: isset($data['total_returned_amount']) ? (string) $data['total_returned_amount'] : null,
            totalVoidedAmount: isset($data['total_voided_amount']) ? (string) $data['total_voided_amount'] : null,
            totalPrepaidOrVoucherAmount: isset($data['total_prepaid_or_voucher_amount'])
                ? (string) $data['total_prepaid_or_voucher_amount']
                : null,
            totalUncollectedServices: isset($data['total_uncollected_services'])
                ? (string) $data['total_uncollected_services']
                : null,
            totalUncollectedInvoiced: isset($data['total_uncollected_invoiced'])
                ? (string) $data['total_uncollected_invoiced']
                : null,
            totalUncollectedDcrToSsn: isset($data['total_uncollected_dcr_to_ssn'])
                ? (string) $data['total_uncollected_dcr_to_ssn']
                : null,
            totalUncollectedComplimentary: isset($data['total_uncollected_complimentary'])
                ? (string) $data['total_uncollected_complimentary']
                : null,
            atecoCode: isset($data['ateco_code']) ? (string) $data['ateco_code'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'vat_rate_code' => $this->vatRateCode,
            'vat_amount' => $this->vatAmount,
            'simplified_vat_allocation' => $this->simplifiedVatAllocation,
            'partial_amount' => $this->partialAmount,
            'total_returned_amount' => $this->totalReturnedAmount,
            'total_voided_amount' => $this->totalVoidedAmount,
            'total_prepaid_or_voucher_amount' => $this->totalPrepaidOrVoucherAmount,
            'total_uncollected_services' => $this->totalUncollectedServices,
            'total_uncollected_invoiced' => $this->totalUncollectedInvoiced,
            'total_uncollected_dcr_to_ssn' => $this->totalUncollectedDcrToSsn,
            'total_uncollected_complimentary' => $this->totalUncollectedComplimentary,
            'ateco_code' => $this->atecoCode,
        ];
    }
}
