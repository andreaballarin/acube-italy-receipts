<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Internal\DecimalAmount;
use AndreaBallarin\ACubeItalyReceipts\Model;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\ReturnPaymentType;

/**
 * Dettaglio di pagamento per un reso sullo stesso PEM (ReturnPaymentDetail della spec).
 */
final class ReturnPaymentDetail extends Model
{
    /**
     * @param ReturnPaymentType $type tipologia di rimborso/storno
     * @param string $amount importo lordo in EUR (massimo 2 decimali, es. "10.00")
     * @param ?int $voucherCount numero di buoni rimborsati (obbligatorio >= 1 per vouchers, null altrimenti)
     *
     * @throws \InvalidArgumentException se importo o voucherCount sono invalidi
     */
    public function __construct(
        public ReturnPaymentType $type,
        public string $amount,
        public ?int $voucherCount = null,
    ) {
        DecimalAmount::assertValid($amount, 'amount', minDecimals: 0, maxDecimals: 2, allowNegative: false);

        if ($type === ReturnPaymentType::Vouchers && ($voucherCount === null || $voucherCount < 1)) {
            throw new \InvalidArgumentException(
                "voucher_count: required (>= 1) when return payment type is 'vouchers'",
            );
        }
        if ($type !== ReturnPaymentType::Vouchers && $voucherCount !== null) {
            throw new \InvalidArgumentException(
                "voucher_count: must be null when return payment type is '{$type->value}'",
            );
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
            type: ReturnPaymentType::from((string) $data['type']),
            amount: (string) $data['amount'],
            voucherCount: isset($data['voucher_count']) ? (int) $data['voucher_count'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        $payload = [
            'type' => $this->type->value,
            'amount' => $this->amount,
        ];

        if ($this->voucherCount !== null) {
            $payload['voucher_count'] = $this->voucherCount;
        }

        return $payload;
    }
}
