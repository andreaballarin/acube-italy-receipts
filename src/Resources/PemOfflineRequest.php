<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\PemOfflineReason;

/** Comunicazione di un periodo di offline di un PEM (PemOfflineRequest della spec). */
final class PemOfflineRequest extends Model
{
    /**
     * @param string $outageStartedAt data/ora di inizio dell'interruzione (formato YYYY-MM-DDTHH:MM:SS)
     * @param PemOfflineReason $reason motivo dell'interruzione
     * @param ?string $notes note opzionali sull'interruzione, max 1000 caratteri
     *
     * @throws \InvalidArgumentException se i dati sono invalidi
     */
    public function __construct(
        public string $outageStartedAt,
        public PemOfflineReason $reason,
        public ?string $notes = null,
    ) {
        if ($outageStartedAt === '') {
            throw new \InvalidArgumentException('outage_started_at: value cannot be empty');
        }
        if ($notes !== null && strlen($notes) > 1000) {
            throw new \InvalidArgumentException('notes must be at most 1000 characters');
        }
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return self
     */
    #[\Override]
    public static function fromArray(array $data): static
    {
        return new self(
            outageStartedAt: (string) $data['outage_started_at'],
            reason: PemOfflineReason::from((string) $data['reason']),
            notes: isset($data['notes']) ? (string) $data['notes'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'outage_started_at' => $this->outageStartedAt,
            'reason' => $this->reason->value,
            'notes' => $this->notes,
        ];
    }
}
