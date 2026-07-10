<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/**
 * Emergency Report registrato lato mf2 (EmergencyReport.EmergencyReportOutput della spec).
 * Restituito da Pem::listEmergencyReports(), Pem::getEmergencyReport() e Pem::createEmergencyReport().
 */
final class EmergencyReportOutput extends Model
{
    /**
     * @param int $id identificativo dell'emergency report
     * @param ?string $closedAt data/ora di chiusura del report
     */
    public function __construct(
        public int $id,
        public ?string $closedAt = null,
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
        ];
    }
}
