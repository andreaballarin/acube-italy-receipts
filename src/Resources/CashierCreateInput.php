<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Payload di creazione di un Cashier (CashierCreateInput della spec). */
final class CashierCreateInput extends Model
{
    /**
     * @param string $email email del cassiere, max 255 caratteri
     * @param string $password password del cassiere, 8-40 caratteri
     * @param string $name nome del cassiere, max 255 caratteri
     * @param ?string $displayName nome opzionale mostrato nel PDF dello scontrino
     *
     * @throws \InvalidArgumentException se i dati sono invalidi
     */
    public function __construct(
        public string $email,
        public string $password,
        public string $name,
        public ?string $displayName = null,
    ) {
        if ($email === '' || !str_contains($email, '@')) {
            throw new \InvalidArgumentException('email must be a valid email address');
        }
        if (strlen($email) > 255) {
            throw new \InvalidArgumentException('email must be at most 255 characters');
        }

        $passwordLen = strlen($password);
        if ($passwordLen < 8 || $passwordLen > 40) {
            throw new \InvalidArgumentException('password must be between 8 and 40 characters');
        }

        if ($name === '' || strlen($name) > 255) {
            throw new \InvalidArgumentException('name must be between 1 and 255 characters');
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
            email: (string) $data['email'],
            password: (string) $data['password'],
            name: (string) $data['name'],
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
            'email' => $this->email,
            'password' => $this->password,
            'name' => $this->name,
            'display_name' => $this->displayName,
        ];
    }
}
