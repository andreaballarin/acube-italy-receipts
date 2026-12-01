<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Internal\DecimalAmount;
use AndreaBallarin\ACubeItalyReceipts\Model;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\ReceiptItemType;

/**
 * Una singola riga di merce/servizio su uno scontrino.
 * Proprietà readonly, costruito via constructor promotion.
 *
 * I campi di importo (quantity, unitPrice, discount, surcharge) sono stringhe
 * per preservare la precisione e garantire correttezza fiscale.
 */
final class ReceiptItem extends Model
{
    /**
     * @param string $quantity quantità (es. "1.00"), esattamente 2 decimali, non vuoto
     * @param string $description descrizione della riga (1-1000 chars)
     * @param string $unitPrice prezzo unitario lordo/IVA inclusa (es. "10.50"), 2-8 decimali
     * @param ReceiptItemType $type tipo di riga (Goods o Service), default Goods
     * @param ?string $vatRateCode aliquota IVA (es. "22.00") o natura exemption (es. "N1"), nullable
     * @param bool $simplifiedVatAllocation se true, ventilazione IVA semplificata (mutuamente esclusivo con vatRateCode)
     * @param string $discount sconto lordo (es. "1.50"), default "0"
     * @param string $surcharge sovrapprezzo lordo (es. "0.50"), default "0"
     * @param bool $prepaidOrVoucher importo già riscosso o voucher monouso, default false
     * @param bool $complimentary articolo gratuito, deduce dal totale senza intaccare la base imponibile, default false
     * @param ?string $atecoCode codice ATECO a 6 caratteri (obbligatorio per merchant multi-attività, null altrimenti)
     *
     * @throws \InvalidArgumentException se valori non sono validi
     */
    public function __construct(
        public string $quantity,
        public string $description,
        public string $unitPrice,
        public ReceiptItemType $type = ReceiptItemType::Goods,
        public ?string $vatRateCode = null,
        public bool $simplifiedVatAllocation = false,
        public string $discount = '0.00',
        public string $surcharge = '0.00',
        public bool $prepaidOrVoucher = false,
        public bool $complimentary = false,
        public ?string $atecoCode = null,
    ) {
        // Validazioni reciproche
        if ($vatRateCode !== null && $simplifiedVatAllocation) {
            throw new \InvalidArgumentException(
                'vat_rate_code must be null when simplified_vat_allocation is true',
            );
        }

        // Validazioni formato importi e quantità
        DecimalAmount::assertValid($quantity, 'quantity', minDecimals: 2, maxDecimals: 2);
        DecimalAmount::assertValid($unitPrice, 'unit_price', minDecimals: 2, maxDecimals: 8);
        DecimalAmount::assertValid($discount, 'discount', minDecimals: 0, maxDecimals: 8, allowNegative: false);
        DecimalAmount::assertValid($surcharge, 'surcharge', minDecimals: 0, maxDecimals: 8, allowNegative: false);

        // Validazione description
        $descriptionLen = strlen($description);
        if ($descriptionLen === 0 || $descriptionLen > 1000) {
            throw new \InvalidArgumentException(
                "description must be between 1 and 1000 characters, got {$descriptionLen}",
            );
        }

        if ($atecoCode !== null && strlen($atecoCode) !== 6) {
            throw new \InvalidArgumentException(
                "ateco_code must be exactly 6 characters, got '" . $atecoCode . "'",
            );
        }
    }

    /**
     * Costruisce un ReceiptItem da un array (decodificato da JSON).
     *
     * @param array<string, mixed> $data l'array con i dati della riga
     *
     * @throws \InvalidArgumentException se i dati sono invalidi
     *
     * @return self
     */
    #[\Override]
    public static function fromArray(array $data): static
    {
        return new self(
            quantity: (string) $data['quantity'],
            description: (string) $data['description'],
            unitPrice: (string) $data['unit_price'],
            type: isset($data['type'])
                ? ReceiptItemType::from((string) $data['type'])
                : ReceiptItemType::Goods,
            vatRateCode: isset($data['vat_rate_code']) ? (string) $data['vat_rate_code'] : null,
            simplifiedVatAllocation: (bool) ($data['simplified_vat_allocation'] ?? false),
            discount: (string) ($data['discount'] ?? '0'),
            surcharge: (string) ($data['surcharge'] ?? '0'),
            prepaidOrVoucher: (bool) ($data['prepaid_or_voucher'] ?? false),
            complimentary: (bool) ($data['complimentary'] ?? false),
            atecoCode: isset($data['ateco_code']) ? (string) $data['ateco_code'] : null,
        );
    }

    /**
     * Serializza la riga in formato JSON (snake_case).
     *
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        $payload = [
            'quantity' => $this->quantity,
            'description' => $this->description,
            'unit_price' => $this->unitPrice,
            'type' => $this->type->value,
            'vat_rate_code' => $this->vatRateCode,
            'simplified_vat_allocation' => $this->simplifiedVatAllocation,
            'discount' => $this->discount,
            'surcharge' => $this->surcharge,
            'prepaid_or_voucher' => $this->prepaidOrVoucher,
            'complimentary' => $this->complimentary,
        ];

        if ($this->atecoCode !== null) {
            $payload['ateco_code'] = $this->atecoCode;
        }

        return $payload;
    }
}
