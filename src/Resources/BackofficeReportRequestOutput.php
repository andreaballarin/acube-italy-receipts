<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Internal\UuidValidator;
use AndreaBallarin\ACubeItalyReceipts\Model;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\BackofficeReportRequestStatus;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\BackofficeReportType;

/** Richiesta di generazione di un back-office report (BackofficeReportRequestOutput della spec, MF1). */
final class BackofficeReportRequestOutput extends Model
{
    /**
     * @param string $requestUuid UUID della richiesta
     * @param BackofficeReportType $type tipologia del report richiesto
     * @param BackofficeReportRequestStatus $status stato della richiesta
     * @param string $requestDatetime data/ora della richiesta (YYYY-MM-DD HH:mm:ss)
     * @param ?array<string, mixed> $filterBy filtro utilizzato nella richiesta
     * @param ?BackofficeReportRequestReportsOutput $reports stato di avanzamento generazione report
     */
    public function __construct(
        public string $requestUuid,
        public BackofficeReportType $type,
        public BackofficeReportRequestStatus $status,
        public string $requestDatetime,
        public ?array $filterBy = null,
        public ?BackofficeReportRequestReportsOutput $reports = null,
    ) {
        UuidValidator::assertValid($requestUuid, 'request_uuid');
    }

    #[\Override]
    public static function fromArray(array $data): static
    {
        return new self(
            requestUuid: (string) $data['request_uuid'],
            type: BackofficeReportType::from((string) $data['type']),
            status: BackofficeReportRequestStatus::from((string) $data['status']),
            requestDatetime: (string) $data['request_datetime'],
            filterBy: isset($data['filter_by']) ? (array) $data['filter_by'] : null,
            reports: isset($data['reports'])
                ? BackofficeReportRequestReportsOutput::fromArray((array) $data['reports'])
                : null,
        );
    }

    #[\Override]
    public function toArray(): array
    {
        return [
            'request_uuid' => $this->requestUuid,
            'type' => $this->type->value,
            'filter_by' => $this->filterBy,
            'status' => $this->status->value,
            'request_datetime' => $this->requestDatetime,
            'reports' => $this->reports?->toArray(),
        ];
    }
}
