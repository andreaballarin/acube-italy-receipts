<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Internal\UuidValidator;
use AndreaBallarin\ACubeItalyReceipts\Model;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\CashierStatus;

/** Rappresentazione sintetica di un Cashier (CashierSimpleOutput della spec), usata nelle liste. */
final class CashierSimpleOutput extends Model
{
    /**
     * @param string $uuid identificatore univoco del cassiere (RFC 4122)
     * @param string $email email del cassiere
     * @param string $name nome del cassiere
     * @param CashierStatus $status stato del cassiere (Active o Disabled)
     * @param ?string $displayName nome opzionale mostrato nel PDF dello scontrino
     */
    public function __construct(
        public string $uuid,
        public string $email,
        public string $name,
        public CashierStatus $status,
        public ?string $displayName = null,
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
            email: (string) $data['email'],
            name: (string) $data['name'],
            status: CashierStatus::from((string) $data['status']),
            displayName: isset($data['display_name']) ? (string) $data['display_name'] : null,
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
            'email' => $this->email,
            'display_name' => $this->displayName,
            'name' => $this->name,
            'status' => $this->status->value,
        ];
    }
}
