<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Pagina di risultati di CashRegisterBasicOutput (Page[TypeVar]Customized[CashRegisterBasicOutput] della spec). */
final class PageCashRegisterBasicOutput extends Model
{
    /**
     * @param array<int, CashRegisterBasicOutput> $members elementi della pagina corrente
     * @param int $total numero totale di elementi su tutte le pagine
     * @param int $page numero della pagina corrente
     * @param int $size dimensione della pagina
     * @param int $pages numero totale di pagine
     */
    public function __construct(
        /** @var CashRegisterBasicOutput[] */
        public array $members,
        public int $total,
        public int $page,
        public int $size,
        public int $pages,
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
            members: array_map(
                static fn (mixed $m): CashRegisterBasicOutput => CashRegisterBasicOutput::fromArray((array) $m),
                (array) $data['members'],
            ),
            total: (int) $data['total'],
            page: (int) $data['page'],
            size: (int) $data['size'],
            pages: (int) $data['pages'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'members' => array_map(static fn (CashRegisterBasicOutput $m): array => $m->toArray(), $this->members),
            'total' => $this->total,
            'page' => $this->page,
            'size' => $this->size,
            'pages' => $this->pages,
        ];
    }
}
