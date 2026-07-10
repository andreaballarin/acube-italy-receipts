<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Comunicazione di un periodo di inattività di un PEM (InactivityPeriodInput della spec). */
final class InactivityPeriodInput extends Model
{
    /**
     * @param string $startAt inizio del periodo di inattività (formato YYYY-MM-DDTHH:MM:SS)
     * @param string $endAt fine del periodo di inattività (formato YYYY-MM-DDTHH:MM:SS)
     *
     * @throws \InvalidArgumentException se un campo è vuoto
     */
    public function __construct(
        public string $startAt,
        public string $endAt,
    ) {
        if ($startAt === '') {
            throw new \InvalidArgumentException('start_at: value cannot be empty');
        }
        if ($endAt === '') {
            throw new \InvalidArgumentException('end_at: value cannot be empty');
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
            startAt: (string) $data['start_at'],
            endAt: (string) $data['end_at'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'start_at' => $this->startAt,
            'end_at' => $this->endAt,
        ];
    }
}
