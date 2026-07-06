<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\ApiResource;
use AndreaBallarin\ACubeItalyReceipts\Internal\IdempotencyGuard;
use AndreaBallarin\ACubeItalyReceipts\Internal\UuidValidator;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\ReceiptStatus;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\ReceiptType;

/**
 * Documento fiscale emesso (scontrino/ricevuta) da Acube.
 * Rappresenta la risposta del server (ReceiptOutput della spec), non il payload di creazione.
 *
 * **Proprietà:** tutti i campi di un documento "vero" emesso sono non-nullable o hanno valori predefiniti.
 * Non ha `items` perché l'API non restituisce le righe dettagliate.
 *
 * Per creare uno scontrino: usa ReceiptDraft e chiama Receipt::create($draft).
 */
final readonly class Receipt extends ApiResource
{
    private const string PATH = '/mf1/receipts';
    private const string VOID_PATH = '/mf1/receipts/void';

    /**
     * @param string $uuid identificatore univoco del documento (RFC 4122)
     * @param ReceiptType $type Sale, Refund, o Void
     * @param string $documentNumber numero fiscale assegnato da Acube (esattamente 9 caratteri)
     * @param string $documentDatetime timestamp ISO 8601 dell'emissione
     * @param bool $isVoidable se il documento può essere annullato
     * @param bool $isReturnable se il documento può essere parzialmente reso
     * @param ReceiptStatus $status Ready o Sent (al fisco)
     * @param ?string $totalAmount importo totale (nullable per void/refund)
     * @param ?string $parentReceiptUuid uuid del documento a cui fa riferimento (per void/refund same-device)
     * @param ?string $pdfUrl URL pubblico per scaricare il PDF (non autenticato)
     */
    public function __construct(
        public string $uuid,
        public ReceiptType $type,
        public string $documentNumber,
        public string $documentDatetime,
        public bool $isVoidable,
        public bool $isReturnable,
        public ReceiptStatus $status,
        public ?string $totalAmount = null,
        public ?string $parentReceiptUuid = null,
        public ?string $pdfUrl = null,
    ) {
        // Validazione UUID
        UuidValidator::assertValid($uuid, 'uuid');
    }

    /**
     * Idrata un Receipt da un array (decodificato dalla risposta Acube).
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
            documentNumber: (string) $data['document_number'],
            documentDatetime: (string) $data['document_datetime'],
            isVoidable: (bool) $data['is_voidable'],
            isReturnable: (bool) $data['is_returnable'],
            status: ReceiptStatus::from((string) $data['status']),
            totalAmount: isset($data['total_amount']) ? (string) $data['total_amount'] : null,
            parentReceiptUuid: isset($data['parent_receipt_uuid']) ? (string) $data['parent_receipt_uuid'] : null,
            pdfUrl: isset($data['pdf_url']) ? (string) $data['pdf_url'] : null,
        );
    }

    /**
     * Serializza il Receipt in formato Acube (ReceiptOutput shape).
     * Utile per caching, logging, o persister in database.
     *
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'uuid' => $this->uuid,
            'type' => $this->type->value,
            'document_number' => $this->documentNumber,
            'document_datetime' => $this->documentDatetime,
            'is_voidable' => $this->isVoidable,
            'is_returnable' => $this->isReturnable,
            'status' => $this->status->value,
            'total_amount' => $this->totalAmount,
            'parent_receipt_uuid' => $this->parentReceiptUuid,
            'pdf_url' => $this->pdfUrl,
        ];
    }

    /**
     * Emette (crea) un nuovo scontrino presso Acube.
     *
     * @param ReceiptDraft $draft la bozza da emettere
     * @param ?string $idempotencyKey chiave opzionale per evitare duplicati nello stesso processo
     * @param int $idempotencyWindowSeconds finestra temporale della guardia (default 60 secondi)
     *
     * @throws \InvalidArgumentException se la draft non è valida
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     * @throws Exceptions\AcubeDuplicateRequestException se lo stesso idempotencyKey è usato entro la finestra
     *
     * @return self il documento appena emesso
     */
    public static function create(
        ReceiptDraft $draft,
        ?string $idempotencyKey = null,
        int $idempotencyWindowSeconds = 60,
    ): self {
        // Controllo idempotenza client-side (best-effort, solo nello stesso processo)
        if ($idempotencyKey !== null) {
            IdempotencyGuard::check($idempotencyKey, $idempotencyWindowSeconds);
        }

        // Invia il payload al server
        $response = self::client()->request('POST', self::PATH, $draft->toArray());

        // Idrata e ritorna il documento emesso
        return self::fromArray($response);
    }

    /**
     * Recupera un documento già emesso tramite il suo UUID.
     *
     * @param string $uuid il documento UUID (RFC 4122)
     *
     * @throws \InvalidArgumentException se l'UUID è malformato
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return self il documento
     */
    public static function get(string $uuid): self
    {
        // Valida l'UUID prima di fare la richiesta
        UuidValidator::assertValid($uuid, 'uuid');

        $response = self::client()->request('GET', self::PATH . '/' . rawurlencode($uuid));
        return self::fromArray($response);
    }

    /**
     * Annulla il documento tramite l'istanza.
     * Richiede che il documento abbia già un documentNumber (es. sia stato fetched/created).
     *
     * @param ?string $additionalText motivo dell'annullamento, opzionale
     *
     * @throws \LogicException se il documento non ha un documentNumber
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return self il documento di void appena emesso
     */
    public function void(?string $additionalText = null): self
    {
        return self::voidByDocumentNumber($this->documentNumber, $additionalText);
    }

    /**
     * Annulla un documento tramite il suo numero fiscale.
     *
     * @param string $documentNumber numero fiscale del documento da annullare (es. "0001-0001")
     * @param ?string $additionalText motivo dell'annullamento, opzionale
     *
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return self il documento di void appena emesso
     */
    public static function voidByDocumentNumber(
        string $documentNumber,
        ?string $additionalText = null,
    ): self {
        // Costruisce il payload
        $body = [];
        $body['document_number'] = $documentNumber;
        if ($additionalText !== null) {
            $body['additional_text'] = $additionalText;
        }

        // Invia la richiesta
        $response = self::client()->request('POST', self::VOID_PATH, $body);

        // Ritorna il documento di void
        return self::fromArray($response);
    }
}
