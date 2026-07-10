<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Payload di aggiornamento di un Cash Register (CashRegisterUpdate della spec). */
final class CashRegisterUpdate extends Model
{
    /**
     * @param string $name nuovo nome descrittivo del cash register
     *
     * @throws \InvalidArgumentException se name è vuoto
     */
    public function __construct(
        public string $name,
    ) {
        if ($name === '') {
            throw new \InvalidArgumentException('name: value cannot be empty');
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
            name: (string) $data['name'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'name' => $this->name,
        ];
    }
}
