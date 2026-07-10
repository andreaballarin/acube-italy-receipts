<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Payload di creazione di un Cash Register (CashRegisterCreate della spec). */
final class CashRegisterCreate extends Model
{
    /**
     * @param string $pemSerialNumber numero seriale del PEM a cui associare il cash register
     * @param string $name nome descrittivo del cash register
     *
     * @throws \InvalidArgumentException se un campo è vuoto
     */
    public function __construct(
        public string $pemSerialNumber,
        public string $name,
    ) {
        if ($pemSerialNumber === '') {
            throw new \InvalidArgumentException('pem_serial_number: value cannot be empty');
        }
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
            pemSerialNumber: (string) $data['pem_serial_number'],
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
            'pem_serial_number' => $this->pemSerialNumber,
            'name' => $this->name,
        ];
    }
}
