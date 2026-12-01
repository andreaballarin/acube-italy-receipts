<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Importi ancora rendibili per tipologia di pagamento (ReturnablePaymentDetails della spec). */
final class ReturnablePaymentDetails extends Model
{
    /**
     * @param string $uncollectedServicesGrossAmount importo lordo servizi non riscossi ancora rendibile
     * @param ?string $cashPaymentAmount importo contanti ancora rendibile
     * @param ?string $electronicPaymentAmount importo elettronico ancora rendibile
     * @param ?ReturnableVouchers $vouchers importo e numero buoni ancora rendibili
     * @param ?string $discountAmount sconto a pagare ancora rendibile
     * @param ?string $uncollectedGoodsGrossAmount importo lordo beni non riscossi ancora rendibile
     */
    public function __construct(
        public string $uncollectedServicesGrossAmount = '0.00',
        public ?string $cashPaymentAmount = null,
        public ?string $electronicPaymentAmount = null,
        public ?ReturnableVouchers $vouchers = null,
        public ?string $discountAmount = null,
        public ?string $uncollectedGoodsGrossAmount = null,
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
            uncollectedServicesGrossAmount: (string) ($data['uncollected_services_gross_amount'] ?? '0.00'),
            cashPaymentAmount: isset($data['cash_payment_amount']) ? (string) $data['cash_payment_amount'] : null,
            electronicPaymentAmount: isset($data['electronic_payment_amount'])
                ? (string) $data['electronic_payment_amount']
                : null,
            vouchers: isset($data['vouchers']) ? ReturnableVouchers::fromArray((array) $data['vouchers']) : null,
            discountAmount: isset($data['discount_amount']) ? (string) $data['discount_amount'] : null,
            uncollectedGoodsGrossAmount: isset($data['uncollected_goods_gross_amount'])
                ? (string) $data['uncollected_goods_gross_amount']
                : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'cash_payment_amount' => $this->cashPaymentAmount,
            'electronic_payment_amount' => $this->electronicPaymentAmount,
            'vouchers' => $this->vouchers?->toArray(),
            'discount_amount' => $this->discountAmount,
            'uncollected_goods_gross_amount' => $this->uncollectedGoodsGrossAmount,
            'uncollected_services_gross_amount' => $this->uncollectedServicesGrossAmount,
        ];
    }
}
