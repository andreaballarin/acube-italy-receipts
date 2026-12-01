<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Pagina di risultati di DeviceEventTransmission (PaginatedResponse[DeviceEventTransmissionOutput] della spec, MF1). */
final class PaginatedResponseDeviceEventTransmission extends Model
{
    /**
     * @param array<int, DeviceEventTransmission> $members elementi della pagina corrente
     * @param int $total numero totale di elementi su tutte le pagine
     * @param int $page numero della pagina corrente
     * @param int $size dimensione della pagina
     * @param int $pages numero totale di pagine
     */
    public function __construct(
        /** @var DeviceEventTransmission[] */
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
                static fn (mixed $m): DeviceEventTransmission => DeviceEventTransmission::fromArray((array) $m),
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
            'members' => array_map(static fn (DeviceEventTransmission $m): array => $m->toArray(), $this->members),
            'total' => $this->total,
            'page' => $this->page,
            'size' => $this->size,
            'pages' => $this->pages,
        ];
    }
}
