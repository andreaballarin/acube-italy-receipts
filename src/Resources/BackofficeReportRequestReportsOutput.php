<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Avanzamento della generazione dei report per una richiesta back-office (BackofficeReportRequestReportsOutput). */
final class BackofficeReportRequestReportsOutput extends Model
{
    public function __construct(
        public bool $ready,
        public int $count,
        public int $readyCount,
    ) {}

    #[\Override]
    public static function fromArray(array $data): static
    {
        return new self(
            ready: (bool) $data['ready'],
            count: (int) $data['count'],
            readyCount: (int) $data['ready_count'],
        );
    }

    #[\Override]
    public function toArray(): array
    {
        return [
            'ready' => $this->ready,
            'count' => $this->count,
            'ready_count' => $this->readyCount,
        ];
    }
}
