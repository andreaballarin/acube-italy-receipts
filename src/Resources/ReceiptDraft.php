<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Internal\DecimalAmount;
use AndreaBallarin\ACubeItalyReceipts\Model;

/**
 * Bozza di scontrino da inviare al server per l'emissione (ReceiptInput della spec Acube).
 * Contiene solo i campi necessari per la creazione, non i campi calcolati/ritornati dal server.
 *
 * Proprietà readonly, nessun uuid/documentNumber/status (questi vengono dalla risposta).
 * Se due campi di customer identification non sono compatibili, il costruttore solleva eccezione.
 */
final readonly class ReceiptDraft extends Model
{
    /**
     * @param array<int, ReceiptItem> $items le righe dello scontrino (almeno una richiesta)
     * @param ?string $customerTaxCode codice fiscale/partita IVA cliente (es. "RSSMRA80A01H501A"), mutualmente esclusivo con customerLotteryCode
     * @param ?string $customerLotteryCode codice lotteria cliente, mutualmente esclusivo con customerTaxCode
     * @param string $discount sconto non su riga, lordo, default "0.00"
     * @param bool $invoiceIssuing Credito - segue fattura (importo non riscosso), default false
     * @param bool $uncollectedDcnToSsn per Distinta Contabile Riepilogativa SSN, default false
     * @param string $servicesUncollectedAmount Credito non riscosso - servizi, default "0.00"
     * @param string $goodsUncollectedAmount Credito non riscosso - bene consegnato, default "0.00"
     * @param string $cashPaymentAmount importo pagato in contanti, default "0.00"
     * @param string $electronicPaymentAmount importo pagato elettronicamente, default "0.00"
     * @param string $ticketRestaurantPaymentAmount importo pagato tramite buono pasto, default "0.00"
     * @param int $ticketRestaurantQuantity numero di buoni pasto utilizzati, default 0
     * @param ?string $additionalText testo aggiuntivo (max 3 righe), nullable
     *
     * @throws \InvalidArgumentException se i dati sono invalidi
     */
    public function __construct(
        /** @var ReceiptItem[] */
        public array $items,
        public ?string $customerTaxCode = null,
        public ?string $customerLotteryCode = null,
        public string $discount = '0.00',
        public bool $invoiceIssuing = false,
        public bool $uncollectedDcnToSsn = false,
        public string $servicesUncollectedAmount = '0.00',
        public string $goodsUncollectedAmount = '0.00',
        public string $cashPaymentAmount = '0.00',
        public string $electronicPaymentAmount = '0.00',
        public string $ticketRestaurantPaymentAmount = '0.00',
        public int $ticketRestaurantQuantity = 0,
        public ?string $additionalText = null,
    ) {
        // Validazioni logiche
        if (count($items) === 0) {
            throw new \InvalidArgumentException('At least one item is required');
        }

        if ($customerTaxCode !== null && $customerLotteryCode !== null) {
            throw new \InvalidArgumentException(
                'customer_tax_code and customer_lottery_code are mutually exclusive',
            );
        }

        // Validazioni formato importi
        DecimalAmount::assertValid($discount, 'discount', minDecimals: 1, maxDecimals: 8);
        DecimalAmount::assertValid($cashPaymentAmount, 'cash_payment_amount', minDecimals: 1, maxDecimals: 8);
        DecimalAmount::assertValid($electronicPaymentAmount, 'electronic_payment_amount', minDecimals: 1, maxDecimals: 8);
        DecimalAmount::assertValid($servicesUncollectedAmount, 'services_uncollected_amount', minDecimals: 1, maxDecimals: 8);
        DecimalAmount::assertValid($goodsUncollectedAmount, 'goods_uncollected_amount', minDecimals: 1, maxDecimals: 8);
        DecimalAmount::assertValid($ticketRestaurantPaymentAmount, 'ticket_restaurant_payment_amount', minDecimals: 1, maxDecimals: 8);
    }

    /**
     * Costruisce una ReceiptDraft da un array.
     *
     * @param array<string, mixed> $data
     *
     * @return self
     */
    #[\Override]
    public static function fromArray(array $data): static
    {
        $items = array_map(
            static fn (mixed $item): ReceiptItem
                => $item instanceof ReceiptItem ? $item : ReceiptItem::fromArray((array) $item),
            (array) ($data['items'] ?? []),
        );

        return new self(
            items: $items,
            customerTaxCode: isset($data['customer_tax_code']) ? (string) $data['customer_tax_code'] : null,
            customerLotteryCode: isset($data['customer_lottery_code']) ? (string) $data['customer_lottery_code'] : null,
            discount: (string) ($data['discount'] ?? '0.00'),
            invoiceIssuing: (bool) ($data['invoice_issuing'] ?? false),
            uncollectedDcnToSsn: (bool) ($data['uncollected_dcn_to_ssn'] ?? false),
            servicesUncollectedAmount: (string) ($data['services_uncollected_amount'] ?? '0.00'),
            goodsUncollectedAmount: (string) ($data['goods_uncollected_amount'] ?? '0.00'),
            cashPaymentAmount: (string) ($data['cash_payment_amount'] ?? '0.00'),
            electronicPaymentAmount: (string) ($data['electronic_payment_amount'] ?? '0.00'),
            ticketRestaurantPaymentAmount: (string) ($data['ticket_restaurant_payment_amount'] ?? '0.00'),
            ticketRestaurantQuantity: (int) ($data['ticket_restaurant_quantity'] ?? 0),
            additionalText: isset($data['additional_text']) ? (string) $data['additional_text'] : null,
        );
    }

    /**
     * Serializza in formato Acube (ReceiptInput shape).
     *
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'items' => array_map(static fn (ReceiptItem $i): array => $i->toArray(), $this->items),
            'customer_tax_code' => $this->customerTaxCode,
            'customer_lottery_code' => $this->customerLotteryCode,
            'discount' => $this->discount,
            'invoice_issuing' => $this->invoiceIssuing,
            'uncollected_dcn_to_ssn' => $this->uncollectedDcnToSsn,
            'services_uncollected_amount' => $this->servicesUncollectedAmount,
            'goods_uncollected_amount' => $this->goodsUncollectedAmount,
            'cash_payment_amount' => $this->cashPaymentAmount,
            'electronic_payment_amount' => $this->electronicPaymentAmount,
            'ticket_restaurant_payment_amount' => $this->ticketRestaurantPaymentAmount,
            'ticket_restaurant_quantity' => $this->ticketRestaurantQuantity,
            'additional_text' => $this->additionalText,
        ];
    }
}
