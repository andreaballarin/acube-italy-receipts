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
final class Receipt extends ApiResource
{
    private const string PATH = '/v1/mf1/receipts';
    private const string VOID_PATH = '/v1/mf1/receipts/void';
    private const string VOID_VIA_DIFFERENT_DEVICE_PATH = '/v1/mf1/receipts/void-via-different-device';
    private const string VOID_WITH_PROOF_PATH = '/v1/mf1/receipts/void-with-proof';
    private const string RETURN_PATH = '/v1/mf1/receipts/return';
    private const string RETURN_VIA_DIFFERENT_DEVICE_PATH = '/v1/mf1/receipts/return-via-different-device';
    private const string RETURN_WITH_PROOF_PATH = '/v1/mf1/receipts/return-with-proof';
    private const string RECEIPTS_FOR_PEM_PATH_FORMAT = '/v1/mf1/pems/%s/receipts';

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

    /**
     * Annulla un documento emesso da un dispositivo diverso (es. un RT o RT Server).
     *
     * @param VoidViaDifferentDeviceInput $input i dati del documento originale da annullare
     *
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return self il documento di void appena emesso
     */
    public static function voidViaDifferentDevice(VoidViaDifferentDeviceInput $input): self
    {
        $response = self::client()->request('POST', self::VOID_VIA_DIFFERENT_DEVICE_PATH, $input->toArray());

        return self::fromArray($response);
    }

    /**
     * Annulla un documento tramite una prova d'acquisto alternativa (es. scontrino POS).
     *
     * @param VoidWithProofInput $input i dati della prova d'acquisto
     *
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return self il documento di void appena emesso
     */
    public static function voidWithProof(VoidWithProofInput $input): self
    {
        $response = self::client()->request('POST', self::VOID_WITH_PROOF_PATH, $input->toArray());

        return self::fromArray($response);
    }

    /**
     * Rende righe di un documento emesso dallo stesso PEM.
     *
     * @param ReturnViaSamePemInput $input le righe da rendere e il numero del documento originale
     *
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return self il documento di reso appena emesso
     */
    public static function returnItems(ReturnViaSamePemInput $input): self
    {
        $response = self::client()->request('POST', self::RETURN_PATH, $input->toArray());

        return self::fromArray($response);
    }

    /**
     * Rende righe di un documento emesso da un dispositivo diverso.
     *
     * @param ReturnViaDifferentDeviceInput $input i dati del documento originale e le righe da rendere
     *
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return self il documento di reso appena emesso
     */
    public static function returnViaDifferentDevice(ReturnViaDifferentDeviceInput $input): self
    {
        $response = self::client()->request('POST', self::RETURN_VIA_DIFFERENT_DEVICE_PATH, $input->toArray());

        return self::fromArray($response);
    }

    /**
     * Rende righe tramite una prova d'acquisto alternativa (es. scontrino POS).
     *
     * @param ReturnViaProofInput $input i dati della prova d'acquisto e le righe da rendere
     *
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return self il documento di reso appena emesso
     */
    public static function returnWithProof(ReturnViaProofInput $input): self
    {
        $response = self::client()->request('POST', self::RETURN_WITH_PROOF_PATH, $input->toArray());

        return self::fromArray($response);
    }

    /**
     * Recupera i dati completi di reso di uno scontrino di vendita: righe con quantità
     * venduta e già resa, codici lotteria, riepiloghi IVA e importi ancora rendibili per pagamento.
     * Sostituisce l'endpoint rimosso `GET /v1/mf1/receipts/{receipt_uuid}/returnable-items`.
     *
     * @param string $uuid il documento UUID (RFC 4122)
     *
     * @throws \InvalidArgumentException se l'UUID è malformato
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return ReturnDataOutput i dati di reso dello scontrino
     */
    public static function returnData(string $uuid): ReturnDataOutput
    {
        UuidValidator::assertValid($uuid, 'uuid');

        $response = self::client()->request('GET', self::PATH . '/' . rawurlencode($uuid) . '/return-data');

        return ReturnDataOutput::fromArray($response);
    }

    /**
     * Recupera le quantità ancora rendibili delle righe di un documento emesso.
     * Chiama internamente `GET /v1/mf1/receipts/{uuid}/return-data` ed estrae `items`.
     *
     * @deprecated Usa Receipt::returnData() per ottenere righe, lotteria, riepilogo IVA e pagamenti rendibili.
     *
     * @param string $uuid il documento UUID (RFC 4122)
     *
     * @throws \InvalidArgumentException se l'UUID è malformato
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return ReturnableReceiptItem[] le righe con le quantità rendibili
     */
    public static function returnableItems(string $uuid): array
    {
        return self::returnData($uuid)->items;
    }

    /**
     * Scarica il PDF di un documento emesso. Endpoint pubblico: non richiede autenticazione.
     *
     * @param string $uuid il documento UUID (RFC 4122)
     *
     * @throws \InvalidArgumentException se l'UUID è malformato
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return string il contenuto binario del PDF
     */
    public static function downloadPdf(string $uuid): string
    {
        UuidValidator::assertValid($uuid, 'uuid');

        $result = self::client()->requestRaw('GET', self::PATH . '/' . rawurlencode($uuid) . '/pdf');

        return $result['body'];
    }

    /**
     * Recupera l'elenco dei documenti emessi da un PEM. Richiede mTLS.
     *
     * @param string $serialNumber numero seriale del PEM
     * @param int $page numero di pagina (default 1)
     * @param int $size dimensione della pagina (default 30)
     * @param ReceiptStatus $status filtro per stato (default Sent)
     * @param string $order ordinamento per document_number, "asc" o "desc" (default "desc")
     * @param ?string $documentNumber filtro per numero fiscale esatto
     * @param ?string $documentDatetimeBefore filtro: emessi entro questa data/ora (inclusa)
     * @param ?string $documentDatetimeStrictlyBefore filtro: emessi prima di questa data/ora (esclusa)
     * @param ?string $documentDatetimeAfter filtro: emessi da questa data/ora (inclusa)
     * @param ?string $documentDatetimeStrictlyAfter filtro: emessi dopo questa data/ora (esclusa)
     * @param ?ReceiptType $type filtro per tipo di documento
     *
     * @throws \InvalidArgumentException se serialNumber è vuoto o order non è "asc"/"desc"
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return PaginatedResponseReceiptOutput la pagina di risultati
     */
    public static function listForPem(
        string $serialNumber,
        int $page = 1,
        int $size = 30,
        ReceiptStatus $status = ReceiptStatus::Sent,
        string $order = 'desc',
        ?string $documentNumber = null,
        ?string $documentDatetimeBefore = null,
        ?string $documentDatetimeStrictlyBefore = null,
        ?string $documentDatetimeAfter = null,
        ?string $documentDatetimeStrictlyAfter = null,
        ?ReceiptType $type = null,
    ): PaginatedResponseReceiptOutput {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }
        if (!in_array($order, ['asc', 'desc'], true)) {
            throw new \InvalidArgumentException("order: must be 'asc' or 'desc', got '{$order}'");
        }

        $query = [
            'page' => $page,
            'size' => $size,
            'status' => $status->value,
            'order' => ['document_number' => $order],
        ];
        if ($documentNumber !== null) {
            $query['document_number'] = $documentNumber;
        }

        $documentDatetime = array_filter([
            'before' => $documentDatetimeBefore,
            'strictly_before' => $documentDatetimeStrictlyBefore,
            'after' => $documentDatetimeAfter,
            'strictly_after' => $documentDatetimeStrictlyAfter,
        ], static fn (?string $value): bool => $value !== null);
        if ($documentDatetime !== []) {
            $query['document_datetime'] = $documentDatetime;
        }

        if ($type !== null) {
            $query['type'] = $type->value;
        }

        $path = sprintf(self::RECEIPTS_FOR_PEM_PATH_FORMAT, rawurlencode($serialNumber)) . '?' . http_build_query($query);
        $response = self::client()->request('GET', $path);

        return PaginatedResponseReceiptOutput::fromArray($response);
    }
}
