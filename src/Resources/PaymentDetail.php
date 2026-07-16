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
     * @param ?int $ticketQuantity quantità di buoni pasto
     *
     * @throws \InvalidArgumentException se il formato dell'importo è invalido
     */
    public function __construct(
        public PaymentType $type,
        public string $amount = '0.00',
        public ?string $description = null,
        public ?int $ticketQuantity = null,
    ) {
        DecimalAmount::assertValid($amount, 'amount', minDecimals: 1, maxDecimals: 8);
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
            ticketQuantity: isset($data['ticket_quantity']) ? (int) $data['ticket_quantity'] : null,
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
            'ticket_quantity' => $this->ticketQuantity,
        ];
    }
}
