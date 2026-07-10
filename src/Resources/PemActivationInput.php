<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Payload per richiedere l'attivazione di un PEM (PemActivationInput della spec). */
final class PemActivationInput extends Model
{
    /**
     * @param string $registrationKey chiave di registrazione ottenuta alla creazione del PEM
     *
     * @throws \InvalidArgumentException se registrationKey è vuota
     */
    public function __construct(
        public string $registrationKey,
    ) {
        if ($registrationKey === '') {
            throw new \InvalidArgumentException('registration_key: value cannot be empty');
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
            registrationKey: (string) $data['registration_key'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'registration_key' => $this->registrationKey,
        ];
    }
}
