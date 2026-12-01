<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Pagina di risultati di BackofficeReport (PaginatedResponse[BackofficeReportOutput] della spec, MF1). */
final class PaginatedResponseBackofficeReport extends Model
{
    /**
     * @param array<int, BackofficeReport> $members
     */
    public function __construct(
        /** @var BackofficeReport[] */
        public array $members,
        public int $total,
        public int $page,
        public int $size,
        public int $pages,
    ) {}

    #[\Override]
    public static function fromArray(array $data): static
    {
        return new self(
            members: array_map(
                static fn (mixed $m): BackofficeReport => BackofficeReport::fromArray((array) $m),
                (array) $data['members'],
            ),
            total: (int) $data['total'],
            page: (int) $data['page'],
            size: (int) $data['size'],
            pages: (int) $data['pages'],
        );
    }

    #[\Override]
    public function toArray(): array
    {
        return [
            'members' => array_map(static fn (BackofficeReport $m): array => $m->toArray(), $this->members),
            'total' => $this->total,
            'page' => $this->page,
            'size' => $this->size,
            'pages' => $this->pages,
        ];
    }
}
