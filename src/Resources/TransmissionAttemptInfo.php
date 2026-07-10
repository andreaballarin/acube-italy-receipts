<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Ultimo tentativo di trasmissione verso MF2/ADE (TransmissionAttemptInfo della spec). */
final class TransmissionAttemptInfo extends Model
{
    /**
     * @param ?string $attemptedAt data/ora dell'ultimo tentativo di trasmissione (ISO 8601)
     * @param ?string $outcome esito dell'ultimo tentativo (es. "success", "failed")
     */
    public function __construct(
        public ?string $attemptedAt = null,
        public ?string $outcome = null,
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
            attemptedAt: isset($data['attempted_at']) ? (string) $data['attempted_at'] : null,
            outcome: isset($data['outcome']) ? (string) $data['outcome'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'attempted_at' => $this->attemptedAt,
            'outcome' => $this->outcome,
        ];
    }
}
