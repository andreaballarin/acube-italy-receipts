<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\ApiResource;
use AndreaBallarin\ACubeItalyReceipts\Internal\UuidValidator;
use AndreaBallarin\ACubeItalyReceipts\ValueObjects\Address;

/**
 * Merchant registrato presso Acube (MerchantOutput della spec).
 * Rappresenta la risposta del server, non il payload di creazione.
 *
 * Per creare un merchant: usa MerchantDraft e chiama Merchant::create($draft).
 * Chiamata con il Supplier JWT, senza mTLS (porta standard).
 */
final class Merchant extends ApiResource
{
    private const string PATH = '/v1/mf2/merchants';
    private const string GET_PATH_FORMAT = '/v1/mf2/merchants/%s';

    /**
     * @param string $uuid identificatore univoco del merchant (RFC 4122)
     * @param string $vatNumber partita IVA
     * @param ?string $fiscalCode codice fiscale assegnato da Acube
     * @param Address $address indirizzo dell'esercizio
     * @param ?string $businessName ragione sociale
     * @param ?string $firstName nome del titolare, se non c'è ragione sociale
     * @param ?string $lastName cognome del titolare, se non c'è ragione sociale
     * @param string $email email di accesso del merchant
     */
    public function __construct(
        public string $uuid,
        public string $vatNumber,
        public ?string $fiscalCode,
        public Address $address,
        public ?string $businessName,
        public ?string $firstName,
        public ?string $lastName,
        public string $email,
    ) {
        UuidValidator::assertValid($uuid, 'uuid');
    }

    /**
     * Idrata un Merchant da un array (decodificato dalla risposta Acube).
     *
     * @param array<string, mixed> $data
     *
     * @return self
     */
    #[\Override]
    public static function fromArray(array $data): static
    {
        return new self(
            uuid: (string) $data['uuid'],
            vatNumber: (string) $data['vat_number'],
            fiscalCode: isset($data['fiscal_code']) ? (string) $data['fiscal_code'] : null,
            address: Address::fromArray((array) $data['address']),
            businessName: isset($data['business_name']) ? (string) $data['business_name'] : null,
            firstName: isset($data['first_name']) ? (string) $data['first_name'] : null,
            lastName: isset($data['last_name']) ? (string) $data['last_name'] : null,
            email: (string) $data['email'],
        );
    }

    /**
     * Serializza il Merchant in formato Acube (MerchantOutput shape).
     *
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'uuid' => $this->uuid,
            'vat_number' => $this->vatNumber,
            'fiscal_code' => $this->fiscalCode,
            'address' => $this->address->toArray(),
            'business_name' => $this->businessName,
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'email' => $this->email,
        ];
    }

    /**
     * Registra un nuovo merchant presso Acube.
     *
     * @param MerchantDraft $draft i dati del merchant da creare
     *
     * @throws \InvalidArgumentException se la draft non è valida
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore (es. 409 su vat_number duplicata)
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return self il merchant appena creato
     */
    public static function create(MerchantDraft $draft): self
    {
        $response = self::client()->request('POST', self::PATH, $draft->toArray());

        return self::fromArray($response);
    }

    /**
     * Recupera l'elenco dei merchant registrati dal Supplier autenticato.
     *
     * @param int $page numero di pagina (default 1)
     * @param int $itemsPerPage dimensione della pagina (default 30, max 100)
     *
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return array<int, self> i merchant registrati
     */
    public static function list(int $page = 1, int $itemsPerPage = 30): array
    {
        $query = ['page' => $page, 'itemsPerPage' => $itemsPerPage];

        $response = self::client()->request('GET', self::PATH . '?' . http_build_query($query));

        return array_map(
            static fn (mixed $item): self => self::fromArray((array) $item),
            $response,
        );
    }

    /**
     * Recupera un merchant tramite il suo UUID.
     *
     * @param string $uuid identificatore del merchant (RFC 4122)
     *
     * @throws \InvalidArgumentException se uuid è malformato
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return self il merchant
     */
    public static function get(string $uuid): self
    {
        UuidValidator::assertValid($uuid, 'uuid');

        $response = self::client()->request('GET', sprintf(self::GET_PATH_FORMAT, rawurlencode($uuid)));

        return self::fromArray($response);
    }

    /**
     * Sostituisce i dati di un merchant esistente.
     *
     * @param string $uuid identificatore del merchant (RFC 4122)
     * @param MerchantUpdateInput $input i nuovi dati del merchant
     *
     * @throws \InvalidArgumentException se uuid è malformato
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return self il merchant aggiornato
     */
    public static function update(string $uuid, MerchantUpdateInput $input): self
    {
        UuidValidator::assertValid($uuid, 'uuid');

        $response = self::client()->request(
            'PUT',
            sprintf(self::GET_PATH_FORMAT, rawurlencode($uuid)),
            $input->toArray(),
        );

        return self::fromArray($response);
    }
}
