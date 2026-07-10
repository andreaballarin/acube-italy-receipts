<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Riferimento a una riga da rendere, per il reso tramite lo stesso PEM (ReturnItem della spec). */
final class ReturnItem extends Model
{
    /**
     * @param int $id id della riga originale da rendere
     * @param string $quantity quantità da rendere (non può superare la quantità originale)
     *
     * @throws \InvalidArgumentException se id non è positivo
     */
    public function __construct(
        public int $id,
        public string $quantity,
    ) {
        if ($id < 1) {
            throw new \InvalidArgumentException('id: must be greater than or equal to 1');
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
            id: (int) $data['id'],
            quantity: (string) $data['quantity'],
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
            'quantity' => $this->quantity,
        ];
    }
}
