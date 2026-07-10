<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Internal\UuidValidator;
use AndreaBallarin\ACubeItalyReceipts\Model;

/**
 * Rappresentazione sintetica di un Cash Register (CashRegisterBasicOutput della spec),
 * usata nelle liste. Per la versione completa con mtls_certificate/private_key vedi CashRegister.
 */
final class CashRegisterBasicOutput extends Model
{
    /**
     * @param string $uuid identificatore univoco del cash register (RFC 4122)
     * @param string $pemSerialNumber numero seriale del PEM associato
     * @param string $name nome descrittivo del cash register
     */
    public function __construct(
        public string $uuid,
        public string $pemSerialNumber,
        public string $name,
    ) {
        UuidValidator::assertValid($uuid, 'uuid');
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
            uuid: (string) $data['uuid'],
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
            'uuid' => $this->uuid,
            'pem_serial_number' => $this->pemSerialNumber,
            'name' => $this->name,
        ];
    }
}
