<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\ApiResource;
use AndreaBallarin\ACubeItalyReceipts\Internal\UuidValidator;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\CashierStatus;

/**
 * Cassiere registrato presso Acube (CashierOutput della spec).
 * Chiamata con il Merchant JWT, senza mTLS (porta standard).
 */
final class Cashier extends ApiResource
{
    private const string PATH = '/v1/mf1/cashiers';

    /**
     * @param string $uuid identificatore univoco del cassiere (RFC 4122)
     * @param string $email email del cassiere
     * @param string $name nome del cassiere
     * @param CashierStatus $status stato del cassiere (Active o Disabled)
     * @param string $merchantUuid uuid del merchant proprietario (RFC 4122)
     * @param ?string $displayName nome opzionale mostrato nel PDF dello scontrino
     */
    public function __construct(
        public string $uuid,
        public string $email,
        public string $name,
        public CashierStatus $status,
        public string $merchantUuid,
        public ?string $displayName = null,
    ) {
        UuidValidator::assertValid($uuid, 'uuid');
        UuidValidator::assertValid($merchantUuid, 'merchant_uuid');
    }

    /**
     * Idrata un Cashier da un array (decodificato dalla risposta Acube).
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
            email: (string) $data['email'],
            name: (string) $data['name'],
            status: CashierStatus::from((string) $data['status']),
            merchantUuid: (string) $data['merchant_uuid'],
            displayName: isset($data['display_name']) ? (string) $data['display_name'] : null,
        );
    }

    /**
     * Serializza il Cashier in formato Acube.
     *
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
            'merchant_uuid' => $this->merchantUuid,
        ];
    }

    /**
     * Recupera l'elenco dei cassieri del merchant autenticato.
     *
     * @param ?CashierStatus $status filtro opzionale per stato
     * @param int $page numero di pagina (default 1)
     * @param int $size dimensione della pagina (default 30)
     *
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return PageCashierSimpleOutput la pagina di risultati
     */
    public static function list(?CashierStatus $status = null, int $page = 1, int $size = 30): PageCashierSimpleOutput
    {
        $query = ['page' => $page, 'size' => $size];
        if ($status !== null) {
            $query['status'] = $status->value;
        }

        $response = self::client()->request('GET', self::PATH . '?' . http_build_query($query));

        return PageCashierSimpleOutput::fromArray($response);
    }

    /**
     * Crea un nuovo cassiere per il merchant autenticato.
     *
     * @param CashierCreateInput $input i dati del cassiere da creare
     *
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return self il cassiere appena creato
     */
    public static function create(CashierCreateInput $input): self
    {
        $response = self::client()->request('POST', self::PATH, $input->toArray());

        return self::fromArray($response);
    }

    /**
     * Recupera il cassiere autenticato.
     *
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return self il cassiere autenticato
     */
    public static function me(): self
    {
        $response = self::client()->request('GET', self::PATH . '/me');

        return self::fromArray($response);
    }

    /**
     * Recupera un cassiere tramite il suo UUID.
     *
     * @param string $uuid identificatore del cassiere (RFC 4122)
     *
     * @throws \InvalidArgumentException se l'UUID è malformato
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return self il cassiere
     */
    public static function get(string $uuid): self
    {
        UuidValidator::assertValid($uuid, 'cashier_id');

        $response = self::client()->request('GET', self::PATH . '/' . rawurlencode($uuid));

        return self::fromArray($response);
    }

    /**
     * Disabilita un cassiere.
     *
     * @param string $uuid identificatore del cassiere (RFC 4122)
     *
     * @throws \InvalidArgumentException se l'UUID è malformato
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return self il cassiere disabilitato
     */
    public static function disable(string $uuid): self
    {
        UuidValidator::assertValid($uuid, 'cashier_id');

        $response = self::client()->request('PUT', self::PATH . '/' . rawurlencode($uuid) . '/disable');

        return self::fromArray($response);
    }
}
