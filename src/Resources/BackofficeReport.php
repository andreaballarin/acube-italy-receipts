<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\ApiResource;
use AndreaBallarin\ACubeItalyReceipts\Internal\UuidValidator;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\BackofficeReportStatus;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\BackofficeReportType;

/**
 * Back-office report di un PEM (BackofficeReportOutput della spec, MF1).
 * Include il nuovo tipo `maintenance_operations` (operazioni di manutenzione e aggiornamenti software)
 * e tutti gli endpoint `/v1/mf1/pems/{serial_number}/backoffice-reports*`.
 */
final class BackofficeReport extends ApiResource
{
    private const string LIST_PATH_FORMAT = '/v1/mf1/pems/%s/backoffice-reports';
    private const string LIST_REQUESTS_PATH_FORMAT = '/v1/mf1/pems/%s/backoffice-reports/requests';
    private const string PDF_PATH_FORMAT = '/v1/mf1/pems/%s/backoffice-reports/%s/pdf';
    private const string DIAGNOSTICS_PATH_FORMAT = '/v1/mf1/pems/%s/backoffice-reports/diagnostics';
    private const string JOURNAL_READING_PATH_FORMAT = '/v1/mf1/pems/%s/backoffice-reports/journal-reading';
    private const string MAINTENANCE_OPERATIONS_PATH_FORMAT = '/v1/mf1/pems/%s/backoffice-reports/maintenance-operations';
    private const string RECEIPTS_PATH_FORMAT = '/v1/mf1/pems/%s/backoffice-reports/receipts';

    /**
     * @param string $uuid UUID del back-office report
     * @param BackofficeReportStatus $status stato del report
     * @param string $issuanceDatetime data/ora di emissione (YYYY-MM-DD HH:mm:ss)
     * @param BackofficeReportType $type tipologia del report
     * @param string $requestUuid UUID della richiesta che ha generato il report
     * @param string $requestDatetime data/ora della richiesta (YYYY-MM-DD HH:mm:ss)
     * @param ?array<string, mixed> $filterBy filtro utilizzato nella richiesta
     * @param ?string $documentNumber numero documento (es. "0002-0008"), null finché non generato
     * @param ?int $journalId ID del journal (solo per journal_closure e journal_reading)
     */
    public function __construct(
        public string $uuid,
        public BackofficeReportStatus $status,
        public string $issuanceDatetime,
        public BackofficeReportType $type,
        public string $requestUuid,
        public string $requestDatetime,
        public ?array $filterBy = null,
        public ?string $documentNumber = null,
        public ?int $journalId = null,
    ) {
        UuidValidator::assertValid($uuid, 'uuid');
        UuidValidator::assertValid($requestUuid, 'request_uuid');
    }

    #[\Override]
    public static function fromArray(array $data): static
    {
        return new self(
            uuid: (string) $data['uuid'],
            status: BackofficeReportStatus::from((string) $data['status']),
            issuanceDatetime: (string) $data['issuance_datetime'],
            type: BackofficeReportType::from((string) $data['type']),
            requestUuid: (string) $data['request_uuid'],
            requestDatetime: (string) $data['request_datetime'],
            filterBy: isset($data['filter_by']) ? (array) $data['filter_by'] : null,
            documentNumber: isset($data['document_number']) ? (string) $data['document_number'] : null,
            journalId: isset($data['journal_id']) ? (int) $data['journal_id'] : null,
        );
    }

    #[\Override]
    public function toArray(): array
    {
        return [
            'uuid' => $this->uuid,
            'status' => $this->status->value,
            'issuance_datetime' => $this->issuanceDatetime,
            'type' => $this->type->value,
            'filter_by' => $this->filterBy,
            'document_number' => $this->documentNumber,
            'journal_id' => $this->journalId,
            'request_uuid' => $this->requestUuid,
            'request_datetime' => $this->requestDatetime,
        ];
    }

    /**
     * Elenca i back-office report di un PEM.
     */
    public static function listForPem(
        string $serialNumber,
        int $page = 1,
        int $size = 30,
        ?BackofficeReportType $type = null,
        ?string $requestUuid = null,
        ?string $issuanceDatetimeBefore = null,
        ?string $issuanceDatetimeStrictlyBefore = null,
        ?string $issuanceDatetimeAfter = null,
        ?string $issuanceDatetimeStrictlyAfter = null,
    ): PaginatedResponseBackofficeReport {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }
        if ($requestUuid !== null) {
            UuidValidator::assertValid($requestUuid, 'request_uuid');
        }

        $query = ['page' => $page, 'size' => $size];
        if ($type !== null) {
            $query['type'] = $type->value;
        }
        if ($requestUuid !== null) {
            $query['request_uuid'] = $requestUuid;
        }
        $issuanceDatetime = array_filter([
            'before' => $issuanceDatetimeBefore,
            'strictly_before' => $issuanceDatetimeStrictlyBefore,
            'after' => $issuanceDatetimeAfter,
            'strictly_after' => $issuanceDatetimeStrictlyAfter,
        ], static fn (?string $v): bool => $v !== null);
        if ($issuanceDatetime !== []) {
            $query['issuance_datetime'] = $issuanceDatetime;
        }

        $path = sprintf(self::LIST_PATH_FORMAT, rawurlencode($serialNumber)) . '?' . http_build_query($query);
        $response = self::client()->request('GET', $path);

        return PaginatedResponseBackofficeReport::fromArray($response);
    }

    /**
     * Elenca le richieste di generazione di back-office report di un PEM.
     */
    public static function listRequestsForPem(
        string $serialNumber,
        int $page = 1,
        int $size = 30,
        ?BackofficeReportType $type = null,
        ?string $requestDatetimeBefore = null,
        ?string $requestDatetimeStrictlyBefore = null,
        ?string $requestDatetimeAfter = null,
        ?string $requestDatetimeStrictlyAfter = null,
    ): PaginatedResponseBackofficeReportRequest {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }

        $query = ['page' => $page, 'size' => $size];
        if ($type !== null) {
            $query['type'] = $type->value;
        }
        $requestDatetime = array_filter([
            'before' => $requestDatetimeBefore,
            'strictly_before' => $requestDatetimeStrictlyBefore,
            'after' => $requestDatetimeAfter,
            'strictly_after' => $requestDatetimeStrictlyAfter,
        ], static fn (?string $v): bool => $v !== null);
        if ($requestDatetime !== []) {
            $query['request_datetime'] = $requestDatetime;
        }

        $path = sprintf(self::LIST_REQUESTS_PATH_FORMAT, rawurlencode($serialNumber)) . '?' . http_build_query($query);
        $response = self::client()->request('GET', $path);

        return PaginatedResponseBackofficeReportRequest::fromArray($response);
    }

    /**
     * Scarica il PDF di un back-office report.
     */
    public static function downloadPdf(string $serialNumber, string $reportUuid): string
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }
        UuidValidator::assertValid($reportUuid, 'report_uuid');

        $result = self::client()->requestRaw(
            'GET',
            sprintf(self::PDF_PATH_FORMAT, rawurlencode($serialNumber), rawurlencode($reportUuid)),
        );

        return $result['body'];
    }

    /**
     * Accoda la generazione di un report di diagnostica (disponibile sia con journal aperto che chiuso).
     *
     * @return string UUID della richiesta accodata (`request_uuid`)
     */
    public static function queueDiagnostics(string $serialNumber): string
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }

        $response = self::client()->request(
            'POST',
            sprintf(self::DIAGNOSTICS_PATH_FORMAT, rawurlencode($serialNumber)),
        );

        return (string) $response['request_uuid'];
    }

    /**
     * Accoda la generazione di un report di lettura del journal.
     *
     * @return string UUID della richiesta accodata (`request_uuid`)
     */
    public static function queueJournalReading(string $serialNumber): string
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }

        $response = self::client()->request(
            'POST',
            sprintf(self::JOURNAL_READING_PATH_FORMAT, rawurlencode($serialNumber)),
        );

        return (string) $response['request_uuid'];
    }

    /**
     * Accoda la generazione del report delle operazioni di manutenzione e aggiornamenti software
     * tra due date (YYYY-MM-DD, entrambe incluse).
     *
     * @param string $serialNumber numero seriale del PEM
     * @param string $startingDate data iniziale (YYYY-MM-DD)
     * @param string $endingDate data finale (YYYY-MM-DD)
     *
     * @return string UUID della richiesta accodata (`request_uuid`)
     */
    public static function queueMaintenanceOperations(
        string $serialNumber,
        string $startingDate,
        string $endingDate,
    ): string {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }
        if ($startingDate === '' || $endingDate === '') {
            throw new \InvalidArgumentException('starting_date and ending_date cannot be empty');
        }

        $response = self::client()->request(
            'POST',
            sprintf(self::MAINTENANCE_OPERATIONS_PATH_FORMAT, rawurlencode($serialNumber)),
            [
                'filter_by' => [
                    'starting_date' => $startingDate,
                    'ending_date' => $endingDate,
                ],
            ],
        );

        return (string) $response['request_uuid'];
    }

    /**
     * Accoda la generazione di un report di dettaglio (`details`) o riepilogo (`summary`) degli scontrini.
     *
     * @param string $serialNumber numero seriale del PEM
     * @param BackofficeReportType $type deve essere Details o Summary
     * @param array<string, mixed> $filterBy filtro (es. `['document_number' => '0001-0001']`,
     *   `['document_numbers' => ['start' => '0001-0001', 'end' => '0001-0009']]`, oppure
     *   `['starting_date' => '2026-01-01', 'ending_date' => '2026-01-31']`)
     *
     * @return string UUID della richiesta accodata (`request_uuid`)
     */
    public static function queueReceipts(
        string $serialNumber,
        BackofficeReportType $type,
        array $filterBy,
    ): string {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }
        if ($type !== BackofficeReportType::Details && $type !== BackofficeReportType::Summary) {
            throw new \InvalidArgumentException(
                "type: must be 'details' or 'summary' for receipts report, got '{$type->value}'",
            );
        }

        $response = self::client()->request(
            'POST',
            sprintf(self::RECEIPTS_PATH_FORMAT, rawurlencode($serialNumber)),
            [
                'type' => $type->value,
                'filter_by' => $filterBy,
            ],
        );

        return (string) $response['request_uuid'];
    }
}
