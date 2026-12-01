<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\ReceiptFormat;

/** Configurazione di stampa di un PEM (PemConfiguration.PemConfigurationOutput della spec, mf2). */
final class PemConfigurationOutput extends Model
{
    /**
     * @param ?ReceiptFormat $receiptFormat formato di stampa dello scontrino
     * @param ?bool $displayCashierName se mostrare il nome del cassiere sullo scontrino
     * @param ?string $receiptHeader testo di intestazione personalizzato
     * @param ?string $footerText testo di chiusura personalizzato
     * @param ?bool $displayCashRegisterName se mostrare il nome del punto cassa sullo scontrino
     * @param ?bool $mealVouchersInvoicedToIssuer se i buoni pasto sono fatturati all'emittente
     */
    public function __construct(
        public ?ReceiptFormat $receiptFormat = null,
        public ?bool $displayCashierName = null,
        public ?string $receiptHeader = null,
        public ?string $footerText = null,
        public ?bool $displayCashRegisterName = null,
        public ?bool $mealVouchersInvoicedToIssuer = null,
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
            receiptFormat: isset($data['receipt_format']) ? ReceiptFormat::from((string) $data['receipt_format']) : null,
            displayCashierName: isset($data['display_cashier_name']) ? (bool) $data['display_cashier_name'] : null,
            receiptHeader: isset($data['receipt_header']) ? (string) $data['receipt_header'] : null,
            footerText: isset($data['footer_text']) ? (string) $data['footer_text'] : null,
            displayCashRegisterName: isset($data['display_cash_register_name'])
                ? (bool) $data['display_cash_register_name']
                : null,
            mealVouchersInvoicedToIssuer: isset($data['meal_vouchers_invoiced_to_issuer'])
                ? (bool) $data['meal_vouchers_invoiced_to_issuer']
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
            'receipt_format' => $this->receiptFormat?->value,
            'display_cashier_name' => $this->displayCashierName,
            'display_cash_register_name' => $this->displayCashRegisterName,
            'receipt_header' => $this->receiptHeader,
            'footer_text' => $this->footerText,
            'meal_vouchers_invoiced_to_issuer' => $this->mealVouchersInvoicedToIssuer,
        ];
    }
}
