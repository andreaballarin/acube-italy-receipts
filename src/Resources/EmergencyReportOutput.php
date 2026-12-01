<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\Mf2ReportStatus;

/**
 * Emergency Report registrato lato mf2 (EmergencyReport.EmergencyReportOutput della spec).
 * Restituito da Pem::listEmergencyReports(), Pem::getEmergencyReport() e Pem::createEmergencyReport().
 */
final class EmergencyReportOutput extends Model
{
    /**
     * @param int $id identificativo dell'emergency report
     * @param ?string $closedAt data/ora di chiusura del report
     * @param ?Mf2ReportStatus $status esito dell'Agenzia delle Entrate (ok, warning, error), null finché non disponibile
     * @param ?string $completedAt data/ora di completamento della trasmissione, null finché non disponibile
     */
    public function __construct(
        public int $id,
        public ?string $closedAt = null,
        public ?Mf2ReportStatus $status = null,
        public ?string $completedAt = null,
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
            id: (int) $data['id'],
            closedAt: isset($data['closed_at']) ? (string) $data['closed_at'] : null,
            status: isset($data['status']) ? Mf2ReportStatus::from((string) $data['status']) : null,
            completedAt: isset($data['completed_at']) ? (string) $data['completed_at'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'closed_at' => $this->closedAt,
            'status' => $this->status?->value,
            'completed_at' => $this->completedAt,
        ];
    }
}
