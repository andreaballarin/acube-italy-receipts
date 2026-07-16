<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\ApiResource;
use AndreaBallarin\ACubeItalyReceipts\Internal\UuidValidator;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\ReceiptType;

/**
 * Dettaglio fiscale completo di un documento emesso (righe + totali), diverso
 * dalla risposta "summary" di Receipt::get(). Chiamata con mTLS + porta 443,
 * come tutti gli endpoint /mf1/receipts*.
 *
 * Classe separata da Receipt perché lo shape è sostanzialmente più ricco
 * (righe di dettaglio, totali fiscali, lotteria, cassiere) e non ha `status`:
 * bolting questi campi opzionali dentro Receipt costringerebbe ogni consumer
 * di create()/get()/void() a gestire nullable che non li riguardano mai.
 */
final class ReceiptDetails extends ApiResource
{
    private const string PATH = '/v1/mf1/receipts';

    /**
     * @param string $uuid identificatore univoco del documento (RFC 4122)
     * @param ReceiptType $type Sale, Refund, o Void
     * @param ?string $totalAmount importo totale (nullable per void/refund)
     * @param string $documentNumber numero fiscale assegnato da Acube
     * @param string $documentDatetime timestamp ISO 8601 dell'emissione
     * @param ?string $parentReceiptUuid uuid del documento a cui fa riferimento
     * @param bool $isVoidable se il documento può essere annullato
     * @param bool $isReturnable se il documento può essere parzialmente reso
     * @param ?string $pdfUrl URL pubblico per scaricare il PDF
     * @param string $totalTaxableAmount imponibile totale
     * @param string $totalUncollectedAmount totale non riscosso
     * @param string $totalVatAmount IVA totale
     * @param string $totalDiscount sconto totale
     * @param ReceiptItem[] $items righe di dettaglio
     * @param ?string $customerLotteryCode codice lotteria cliente
     * @param ?string $cashierUuid uuid del cassiere che ha emesso il documento
     */
    public function __construct(
        public string $uuid,
        public ReceiptType $type,
        public ?string $totalAmount,
        public string $documentNumber,
        public string $documentDatetime,
        public ?string $parentReceiptUuid,
        public bool $isVoidable,
        public bool $isReturnable,
        public ?string $pdfUrl,
        public string $totalTaxableAmount,
        public string $totalUncollectedAmount,
        public string $totalVatAmount,
        public string $totalDiscount,
        /** @var ReceiptItem[] */
        public array $items,
        public ?string $customerLotteryCode,
        public ?string $cashierUuid,
    ) {
        UuidValidator::assertValid($uuid, 'uuid');
    }

    /**
     * Idrata un ReceiptDetails da un array (decodificato dalla risposta Acube).
     *
     * @param array<string, mixed> $data
     *
     * @return self
     */
    #[\Override]
    public static function fromArray(array $data): static
    {
        return new self(
            uuid: (string) $data['uuid'],
            type: ReceiptType::from((string) $data['type']),
            totalAmount: isset($data['total_amount']) ? (string) $data['total_amount'] : null,
            documentNumber: (string) $data['document_number'],
            documentDatetime: (string) $data['document_datetime'],
            parentReceiptUuid: isset($data['parent_receipt_uuid']) ? (string) $data['parent_receipt_uuid'] : null,
            isVoidable: (bool) $data['is_voidable'],
            isReturnable: (bool) $data['is_returnable'],
            pdfUrl: isset($data['pdf_url']) ? (string) $data['pdf_url'] : null,
            totalTaxableAmount: (string) $data['total_taxable_amount'],
            totalUncollectedAmount: (string) $data['total_uncollected_amount'],
            totalVatAmount: (string) $data['total_vat_amount'],
            totalDiscount: (string) $data['total_discount'],
            items: array_map(
                static fn (mixed $item): ReceiptItem => ReceiptItem::fromArray((array) $item),
                (array) ($data['items'] ?? []),
            ),
            customerLotteryCode: isset($data['customer_lottery_code']) ? (string) $data['customer_lottery_code'] : null,
            cashierUuid: isset($data['cashier_uuid']) ? (string) $data['cashier_uuid'] : null,
        );
    }

    /**
     * Serializza il ReceiptDetails in formato Acube.
     *
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'uuid' => $this->uuid,
            'type' => $this->type->value,
            'total_amount' => $this->totalAmount,
            'document_number' => $this->documentNumber,
            'document_datetime' => $this->documentDatetime,
            'parent_receipt_uuid' => $this->parentReceiptUuid,
            'is_voidable' => $this->isVoidable,
            'is_returnable' => $this->isReturnable,
            'pdf_url' => $this->pdfUrl,
            'total_taxable_amount' => $this->totalTaxableAmount,
            'total_uncollected_amount' => $this->totalUncollectedAmount,
            'total_vat_amount' => $this->totalVatAmount,
            'total_discount' => $this->totalDiscount,
            'items' => array_map(static fn (ReceiptItem $i): array => $i->toArray(), $this->items),
            'customer_lottery_code' => $this->customerLotteryCode,
            'cashier_uuid' => $this->cashierUuid,
        ];
    }

    /**
     * Recupera il dettaglio fiscale completo (righe + totali) di un documento emesso.
     *
     * @param string $uuid il documento UUID (RFC 4122)
     *
     * @throws \InvalidArgumentException se l'UUID è malformato
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return self il dettaglio del documento
     */
    public static function get(string $uuid): self
    {
        UuidValidator::assertValid($uuid, 'uuid');

        $response = self::client()->request('GET', self::PATH . '/' . rawurlencode($uuid) . '/details');

        return self::fromArray($response);
    }
}
