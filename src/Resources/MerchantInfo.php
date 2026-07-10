<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Informazioni sul merchant proprietario del PEM (MerchantInfo della spec). */
final class MerchantInfo extends Model
{
    /**
     * @param ?string $vatNumber partita IVA del merchant (es. "IT12345678901")
     * @param ?string $fiscalCode codice fiscale del merchant
     * @param ?string $businessName ragione sociale del merchant
     */
    public function __construct(
        public ?string $vatNumber = null,
        public ?string $fiscalCode = null,
        public ?string $businessName = null,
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
            vatNumber: isset($data['vat_number']) ? (string) $data['vat_number'] : null,
            fiscalCode: isset($data['fiscal_code']) ? (string) $data['fiscal_code'] : null,
            businessName: isset($data['business_name']) ? (string) $data['business_name'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'vat_number' => $this->vatNumber,
            'fiscal_code' => $this->fiscalCode,
            'business_name' => $this->businessName,
        ];
    }
}
