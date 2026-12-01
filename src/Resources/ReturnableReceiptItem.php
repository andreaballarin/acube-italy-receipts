<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\ReceiptItemType;

/** Riga di uno scontrino con l'informazione sulla quantità ancora rendibile (ReturnableReceiptItem della spec). */
final class ReturnableReceiptItem extends Model
{
    /**
     * @param int $id id della riga
     * @param string $quantity quantità rendibile (es. "1.00"), esattamente 2 decimali
     * @param string $returnedQuantity quantità già resa (es. "1.00"), esattamente 2 decimali
     * @param string $description descrizione della riga (1-1000 chars)
     * @param string $unitPrice prezzo unitario lordo/IVA inclusa, 2-8 decimali
     * @param ?string $vatRateCode aliquota IVA (es. "22.00") o Codice Natura (es. "N1"); chiave sempre presente, valore nullable
     * @param ReceiptItemType $type tipo di riga (Goods o Service), default Goods
     * @param bool $simplifiedVatAllocation ventilazione IVA; se true, vatRateCode deve essere null
     * @param string $discount sconto lordo, default "0"
     * @param bool $prepaidOrVoucher importo già riscosso o voucher monouso, default false
     * @param bool $complimentary articolo gratuito, default false
     * @param string $surcharge maggiorazione lorda, default "0"
     * @param ?string $atecoCode codice ATECO a 6 caratteri (null per mono-attività)
     */
    public function __construct(
        public int $id,
        public string $quantity,
        public string $returnedQuantity,
        public string $description,
        public string $unitPrice,
        public ?string $vatRateCode = null,
        public ReceiptItemType $type = ReceiptItemType::Goods,
        public bool $simplifiedVatAllocation = false,
        public string $discount = '0',
        public bool $prepaidOrVoucher = false,
        public bool $complimentary = false,
        public string $surcharge = '0',
        public ?string $atecoCode = null,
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
            id: (int) $data['id'],
            quantity: (string) $data['quantity'],
            returnedQuantity: (string) $data['returned_quantity'],
            description: (string) $data['description'],
            unitPrice: (string) $data['unit_price'],
            vatRateCode: isset($data['vat_rate_code']) ? (string) $data['vat_rate_code'] : null,
            type: isset($data['type']) ? ReceiptItemType::from((string) $data['type']) : ReceiptItemType::Goods,
            simplifiedVatAllocation: (bool) ($data['simplified_vat_allocation'] ?? false),
            discount: (string) ($data['discount'] ?? '0'),
            prepaidOrVoucher: (bool) ($data['prepaid_or_voucher'] ?? false),
            complimentary: (bool) ($data['complimentary'] ?? false),
            surcharge: (string) ($data['surcharge'] ?? '0'),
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
            'id' => $this->id,
            'type' => $this->type->value,
            'quantity' => $this->quantity,
            'returned_quantity' => $this->returnedQuantity,
            'description' => $this->description,
            'unit_price' => $this->unitPrice,
            'vat_rate_code' => $this->vatRateCode,
            'simplified_vat_allocation' => $this->simplifiedVatAllocation,
            'discount' => $this->discount,
            'surcharge' => $this->surcharge,
            'prepaid_or_voucher' => $this->prepaidOrVoucher,
            'complimentary' => $this->complimentary,
            'ateco_code' => $this->atecoCode,
        ];
    }
}
