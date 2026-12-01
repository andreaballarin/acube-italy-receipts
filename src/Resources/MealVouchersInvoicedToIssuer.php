<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/**
 * Stato dell'opzione "buoni pasto fatturati all'emittente" per un PEM
 * (MealVouchersInvoicedToIssuer della spec, MF1).
 */
final class MealVouchersInvoicedToIssuer extends Model
{
    /**
     * @param bool $enabled valore attualmente in vigore
     * @param ?string $lastSwitchedAt data/ora dell'ultimo cambio di stato (YYYY-MM-DDTHH:MM:SS), nullable
     * @param ?string $nextSwitchAt data/ora in cui è pianificato il prossimo cambio di stato, nullable
     */
    public function __construct(
        public bool $enabled,
        public ?string $lastSwitchedAt = null,
        public ?string $nextSwitchAt = null,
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
            enabled: (bool) $data['enabled'],
            lastSwitchedAt: isset($data['last_switched_at']) ? (string) $data['last_switched_at'] : null,
            nextSwitchAt: isset($data['next_switch_at']) ? (string) $data['next_switch_at'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'enabled' => $this->enabled,
            'last_switched_at' => $this->lastSwitchedAt,
            'next_switch_at' => $this->nextSwitchAt,
        ];
    }
}
