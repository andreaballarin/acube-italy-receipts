<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;
use AndreaBallarin\ACubeItalyReceipts\ValueObjects\Address;

/**
 * Payload di creazione di un merchant (MerchantInput della spec Acube).
 * Il Supplier chiama Merchant::create($draft) per registrare il business owner
 * che userà il software per emettere scontrini.
 */
final class MerchantDraft extends Model
{
    /**
     * @param string $vatNumber partita IVA, esattamente 11 cifre
     * @param Address $address indirizzo dell'esercizio (ereditato poi dal PEM)
     * @param string $businessName ragione sociale
     * @param string $email email di accesso del merchant
     * @param string $password password di accesso del merchant
     *
     * @throws \InvalidArgumentException se i dati sono invalidi
     */
    public function __construct(
        public string $vatNumber,
        public Address $address,
        public string $businessName,
        public string $email,
        public string $password,
    ) {
        if (!preg_match('/^\d{11}$/', $vatNumber)) {
            throw new \InvalidArgumentException(
                "vat_number: must be exactly 11 digits, got '{$vatNumber}'",
            );
        }

        if ($businessName === '') {
            throw new \InvalidArgumentException('business_name: value cannot be empty');
        }

        if ($email === '' || !str_contains($email, '@')) {
            throw new \InvalidArgumentException('email must be a valid email address');
        }

        if ($password === '') {
            throw new \InvalidArgumentException('password cannot be empty');
        }
    }

    /**
     * Costruisce una MerchantDraft da un array.
     *
     * @param array<string, mixed> $data
     *
     * @return self
     */
    #[\Override]
    public static function fromArray(array $data): static
    {
        return new self(
            vatNumber: (string) $data['vat_number'],
            address: Address::fromArray((array) $data['address']),
            businessName: (string) $data['business_name'],
            email: (string) $data['email'],
            password: (string) $data['password'],
        );
    }

    /**
     * Serializza in formato Acube (MerchantInput shape).
     *
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'vat_number' => $this->vatNumber,
            'address' => $this->address->toArray(),
            'business_name' => $this->businessName,
            'email' => $this->email,
            'password' => $this->password,
        ];
    }
}
