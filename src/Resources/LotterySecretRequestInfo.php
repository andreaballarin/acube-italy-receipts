<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Ultima richiesta di codice segreto al sistema Lotteria (LotterySecretRequestInfo della spec). */
final class LotterySecretRequestInfo extends Model
{
    /**
     * @param ?string $requestedAt data/ora dell'ultima richiesta di codice segreto (ISO 8601)
     * @param ?string $outcome esito dell'ultima richiesta (es. "success", "failed")
     */
    public function __construct(
        public ?string $requestedAt = null,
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
            requestedAt: isset($data['requested_at']) ? (string) $data['requested_at'] : null,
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
            'requested_at' => $this->requestedAt,
            'outcome' => $this->outcome,
        ];
    }
}
