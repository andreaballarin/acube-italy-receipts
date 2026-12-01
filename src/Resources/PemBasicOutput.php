<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;
use AndreaBallarin\ACubeItalyReceipts\ValueObjects\Address;

/**
 * Rappresentazione sintetica di un PEM lato mf2 (Pem.PemOutput della spec).
 * Restituita da Pem::summary() e Pem::listForMerchant().
 * Per il dettaglio lato mf1 (con status, address, journalStatus) usare PemDetailedOutput via Pem::get().
 */
final class PemBasicOutput extends Model
{
    /**
     * @param string $serialNumber identificativo del PEM (es. "A2F4-000001")
     * @param string $type tipologia del PEM
     * @param string $status stato del PEM
     * @param Address $address indirizzo fisico del PEM
     * @param ?bool $configurationSynchronised se la configurazione del PEM è sincronizzata
     */
    public function __construct(
        public string $serialNumber,
        public string $type,
        public string $status,
        public Address $address,
        public ?bool $configurationSynchronised = null,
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
            serialNumber: (string) $data['serial_number'],
            type: (string) $data['type'],
            status: (string) $data['status'],
            address: Address::fromArray((array) $data['address']),
            configurationSynchronised: isset($data['configuration_synchronised'])
                ? (bool) $data['configuration_synchronised']
                : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'serial_number' => $this->serialNumber,
            'type' => $this->type,
            'status' => $this->status,
            'address' => $this->address->toArray(),
            'configuration_synchronised' => $this->configurationSynchronised,
        ];
    }
}
