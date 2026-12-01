<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Internal\DecimalAmount;
use AndreaBallarin\ACubeItalyReceipts\Model;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\PaymentType;

/**
 * Payment details of the receipt (PaymentDetail della spec).
 */
final class PaymentDetail extends Model
{
    /**
     * @param PaymentType $type tipo di pagamento
     * @param string $amount importo del pagamento, default "0.00"
     * @param ?string $description descrizione del pagamento
     * @param ?int $voucherCount numero di buoni (obbligatorio per meal_vouchers e other_vouchers, null altrimenti)
     *
     * @throws \InvalidArgumentException se il formato dell'importo o voucherCount sono invalidi
     */
    public function __construct(
        public PaymentType $type,
        public string $amount = '0.00',
        public ?string $description = null,
        public ?int $voucherCount = null,
    ) {
        DecimalAmount::assertValid($amount, 'amount', minDecimals: 1, maxDecimals: 8);

        $isVoucher = $type === PaymentType::MealVouchers || $type === PaymentType::OtherVouchers;
        if ($isVoucher && ($voucherCount === null || $voucherCount < 1)) {
            throw new \InvalidArgumentException(
                "voucher_count: required (>= 1) when payment type is '{$type->value}'",
            );
        }
        if (!$isVoucher && $voucherCount !== null) {
            throw new \InvalidArgumentException(
                "voucher_count: must be null when payment type is '{$type->value}'",
            );
        }
    }

    /**
     * Costruisce un PaymentDetail da array.
     *
     * @param array<string, mixed> $data
     *
     * @return self
     */
    #[\Override]
    public static function fromArray(array $data): static
    {
        return new self(
            type: PaymentType::from((string) $data['type']),
            amount: (string) ($data['amount'] ?? '0.00'),
            description: isset($data['description']) ? (string) $data['description'] : null,
            voucherCount: isset($data['voucher_count']) ? (int) $data['voucher_count'] : null,
        );
    }

    /**
     * Serializza il PaymentDetail per l'invio all'API.
     *
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'type' => $this->type->value,
            'amount' => $this->amount,
            'description' => $this->description,
            'voucher_count' => $this->voucherCount,
        ];
    }
}
