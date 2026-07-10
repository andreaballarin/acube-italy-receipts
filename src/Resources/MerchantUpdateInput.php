<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;
use AndreaBallarin\ACubeItalyReceipts\ValueObjects\Address;

/**
 * Payload di aggiornamento di un merchant (Merchant.MerchantUpdateInput della spec, mf2).
 * Tutti i campi sono opzionali: solo quelli valorizzati vengono inviati.
 * Usato da Merchant::update().
 */
final class MerchantUpdateInput extends Model
{
    /**
     * @param ?string $businessName ragione sociale del merchant
     * @param ?string $firstName nome del titolare, se non c'è ragione sociale
     * @param ?string $lastName cognome del titolare, se non c'è ragione sociale
     * @param ?Address $address indirizzo dell'esercizio
     */
    public function __construct(
        public ?string $businessName = null,
        public ?string $firstName = null,
        public ?string $lastName = null,
        public ?Address $address = null,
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
            businessName: isset($data['business_name']) ? (string) $data['business_name'] : null,
            firstName: isset($data['first_name']) ? (string) $data['first_name'] : null,
            lastName: isset($data['last_name']) ? (string) $data['last_name'] : null,
            address: isset($data['address']) ? Address::fromArray((array) $data['address']) : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'business_name' => $this->businessName,
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'address' => $this->address?->toArray(),
        ];
    }
}
