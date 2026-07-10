<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\ValueObjects;

/**
 * Indirizzo fisico, usato sia per la creazione del merchant (indirizzo dell'esercizio)
 * sia nella risposta di Acube (il PEM eredita l'indirizzo dal merchant).
 */
final readonly class Address
{
    /**
     * @param string $streetAddress via/piazza (es. "Via Roma")
     * @param string $streetNumber numero civico (es. "12")
     * @param string $zipCode CAP (es. "00100")
     * @param string $city città
     * @param string $province sigla provincia (es. "RM")
     *
     * @throws \InvalidArgumentException se un campo è vuoto
     */
    public function __construct(
        public string $streetAddress,
        public string $streetNumber,
        public string $zipCode,
        public string $city,
        public string $province,
    ) {
        foreach ([
            'street_address' => $streetAddress,
            'street_number' => $streetNumber,
            'zip_code' => $zipCode,
            'city' => $city,
            'province' => $province,
        ] as $field => $value) {
            if ($value === '') {
                throw new \InvalidArgumentException("{$field}: value cannot be empty");
            }
        }
    }

    /**
     * Costruisce un Address da un array (decodificato da JSON).
     *
     * @param array<string, mixed> $data
     *
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            streetAddress: (string) $data['street_address'],
            streetNumber: (string) $data['street_number'],
            zipCode: (string) $data['zip_code'],
            city: (string) $data['city'],
            province: (string) $data['province'],
        );
    }

    /**
     * Serializza in formato Acube (snake_case).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'street_address' => $this->streetAddress,
            'street_number' => $this->streetNumber,
            'zip_code' => $this->zipCode,
            'city' => $this->city,
            'province' => $this->province,
        ];
    }
}
