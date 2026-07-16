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
final class ReceiptDraft extends Model
{
    /**
     * @param array<int, ReceiptItem> $items le righe dello scontrino (almeno una richiesta)
     * @param ?string $customerTaxCode codice fiscale/partita IVA cliente (es. "RSSMRA80A01H501A"), mutualmente esclusivo con customerLotteryCode
     * @param ?string $customerLotteryCode codice lotteria cliente, mutualmente esclusivo con customerTaxCode
     * @param array<int, PaymentDetail> $paymentDetails array di dettagli di pagamento, opzionale
     * @param bool $invoiceIssuing Credito - segue fattura (importo non riscosso), default false
     * @param bool $uncollectedDcrToSsn per Distinta Contabile Riepilogativa SSN, default false
     * @param ?string $additionalText testo aggiuntivo (max 3 righe), nullable
     *
     * @throws \InvalidArgumentException se i dati sono invalidi
     */
    public function __construct(
        /** @var ReceiptItem[] */
        public array $items,
        public ?string $customerTaxCode = null,
        public ?string $customerLotteryCode = null,
        /** @var PaymentDetail[] */
        public array $paymentDetails = [],
        public bool $invoiceIssuing = false,
        public bool $uncollectedDcrToSsn = false,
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

        // Validazioni logic per paymentDetails e altri formati se necessari
        foreach ($paymentDetails as $paymentDetail) {
            if (!$paymentDetail instanceof PaymentDetail) {
                throw new \InvalidArgumentException('paymentDetails must be an array of PaymentDetail objects');
            }
        }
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

        $paymentDetails = array_map(
            static fn (mixed $pd): PaymentDetail
                => $pd instanceof PaymentDetail ? $pd : PaymentDetail::fromArray((array) $pd),
            (array) ($data['payment_details'] ?? []),
        );

        return new self(
            items: $items,
            customerTaxCode: isset($data['customer_tax_code']) ? (string) $data['customer_tax_code'] : null,
            customerLotteryCode: isset($data['customer_lottery_code']) ? (string) $data['customer_lottery_code'] : null,
            paymentDetails: $paymentDetails,
            invoiceIssuing: (bool) ($data['invoice_issuing'] ?? false),
            uncollectedDcrToSsn: (bool) ($data['uncollected_dcr_to_ssn'] ?? false),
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
            'payment_details' => array_map(static fn (PaymentDetail $pd): array => $pd->toArray(), $this->paymentDetails),
            'invoice_issuing' => $this->invoiceIssuing,
            'uncollected_dcr_to_ssn' => $this->uncollectedDcrToSsn,
            'additional_text' => $this->additionalText,
        ];
    }
}
