<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Internal\DecimalAmount;
use AndreaBallarin\ACubeItalyReceipts\Model;

/**
 * Payload per l'upload di un Emergency Report lato mf2 (Pem.EmergencyReportInput della spec).
 * Usato da Pem::createEmergencyReport(). A differenza di EmergencyReportInput (mf1),
 * solo `datetime` è obbligatorio: `documentsCount` ed `entries` sono opzionali.
 */
final class EmergencyReportCreateInput extends Model
{
    /**
     * @param ?string $datetime data/ora della chiusura giornaliera (formato YYYY-MM-DDTHH:MM:SS)
     * @param ?int $documentsCount numero di documenti commerciali inclusi in questa trasmissione
     * @param array<int, DailyReportEntry> $entries voci di riepilogo
     * @param string $cashPaymentAmount totale pagato in contanti, default "0.00"
     * @param string $electronicPaymentAmount totale pagato elettronicamente, default "0.00"
     * @param string $discount sconto applicato in fase di pagamento, default "0.00"
     * @param string $ticketRestaurantPaymentAmount totale pagato con ticket, default "0.00"
     * @param int $ticketRestaurantQuantity numero di ticket usati, default 0
     *
     * @throws \InvalidArgumentException se i dati sono invalidi
     */
    public function __construct(
        public ?string $datetime,
        public ?int $documentsCount = null,
        /** @var DailyReportEntry[] */
        public array $entries = [],
        public string $cashPaymentAmount = '0.00',
        public string $electronicPaymentAmount = '0.00',
        public string $discount = '0.00',
        public string $ticketRestaurantPaymentAmount = '0.00',
        public int $ticketRestaurantQuantity = 0,
    ) {
        if ($documentsCount !== null && $documentsCount <= 0) {
            throw new \InvalidArgumentException('documents_count: must be greater than 0');
        }

        DecimalAmount::assertValid($cashPaymentAmount, 'cash_payment_amount', minDecimals: 2, maxDecimals: 2);
        DecimalAmount::assertValid($electronicPaymentAmount, 'electronic_payment_amount', minDecimals: 2, maxDecimals: 2);
        DecimalAmount::assertValid($discount, 'discount', minDecimals: 2, maxDecimals: 2);
        DecimalAmount::assertValid(
            $ticketRestaurantPaymentAmount,
            'ticket_restaurant_payment_amount',
            minDecimals: 2,
            maxDecimals: 2,
        );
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
            datetime: isset($data['datetime']) ? (string) $data['datetime'] : null,
            documentsCount: isset($data['documents_count']) ? (int) $data['documents_count'] : null,
            entries: array_map(
                static fn (mixed $entry): DailyReportEntry => DailyReportEntry::fromArray((array) $entry),
                (array) ($data['entries'] ?? []),
            ),
            cashPaymentAmount: (string) ($data['cash_payment_amount'] ?? '0.00'),
            electronicPaymentAmount: (string) ($data['electronic_payment_amount'] ?? '0.00'),
            discount: (string) ($data['discount'] ?? '0.00'),
            ticketRestaurantPaymentAmount: (string) ($data['ticket_restaurant_payment_amount'] ?? '0.00'),
            ticketRestaurantQuantity: (int) ($data['ticket_restaurant_quantity'] ?? 0),
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'datetime' => $this->datetime,
            'documents_count' => $this->documentsCount,
            'cash_payment_amount' => $this->cashPaymentAmount,
            'electronic_payment_amount' => $this->electronicPaymentAmount,
            'discount' => $this->discount,
            'ticket_restaurant_payment_amount' => $this->ticketRestaurantPaymentAmount,
            'ticket_restaurant_quantity' => $this->ticketRestaurantQuantity,
            'entries' => array_map(static fn (DailyReportEntry $e): array => $e->toArray(), $this->entries),
        ];
    }
}
