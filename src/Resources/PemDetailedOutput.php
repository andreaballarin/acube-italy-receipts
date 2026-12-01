<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\PEMJournalStatus;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\PEMStatus;
use AndreaBallarin\ACubeItalyReceipts\ValueObjects\Address;

/** Dettaglio di un PEM (PemDetailedOutput della spec), include la registration_key se presente. */
final class PemDetailedOutput extends Model
{
    /**
     * @param string $serialNumber identificativo del PEM (es. "A2F4-000001")
     * @param PEMStatus $status stato del PEM presso l'Agenzia delle Entrate
     * @param Address $address indirizzo fisico del PEM
     * @param ?PEMJournalStatus $journalStatus stato del journal attivo; valorizzato solo se status è Online
     * @param ?string $registrationKey chiave di registrazione, presente solo finché il PEM non è stato attivato
     * @param ?MealVouchersInvoicedToIssuer $mealVouchersInvoicedToIssuer stato dell'opzione buoni pasto fatturati all'emittente
     */
    public function __construct(
        public string $serialNumber,
        public PEMStatus $status,
        public Address $address,
        public ?PEMJournalStatus $journalStatus,
        public ?string $registrationKey,
        public ?MealVouchersInvoicedToIssuer $mealVouchersInvoicedToIssuer = null,
    ) {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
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
            serialNumber: (string) $data['serial_number'],
            status: PEMStatus::from((string) $data['status']),
            address: Address::fromArray((array) $data['address']),
            journalStatus: isset($data['journal_status'])
                ? PEMJournalStatus::from((string) $data['journal_status'])
                : null,
            registrationKey: isset($data['registration_key']) ? (string) $data['registration_key'] : null,
            mealVouchersInvoicedToIssuer: isset($data['meal_vouchers_invoiced_to_issuer'])
                ? MealVouchersInvoicedToIssuer::fromArray((array) $data['meal_vouchers_invoiced_to_issuer'])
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
            'status' => $this->status->value,
            'address' => $this->address->toArray(),
            'journal_status' => $this->journalStatus?->value,
            'registration_key' => $this->registrationKey,
            'meal_vouchers_invoiced_to_issuer' => $this->mealVouchersInvoicedToIssuer?->toArray(),
        ];
    }
}
