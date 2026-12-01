<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\ApiResource;
use AndreaBallarin\ACubeItalyReceipts\Internal\UuidValidator;

/**
 * Cash Register (dispositivo/software di registrazione) associato a un PEM attivato.
 *
 * `create()` è l'endpoint che **rilascia** il certificato mTLS e la chiave privata
 * usati poi da Receipt/ReceiptDetails: per questo motivo non richiede a sua volta mTLS
 * (chiamata con Merchant JWT, senza mTLS, porta standard), come `list()`, `get()` e `update()`.
 *
 * Nota: Acube restituisce mtlsCertificate/privateKey con i newline doppiamente
 * escapati (`\n` letterale). Questa classe li converte automaticamente in newline
 * reali in fase di hydration, così le stringhe sono pronte per essere scritte su disco.
 */
final class CashRegister extends ApiResource
{
    private const string PATH = '/v1/mf1/cash-registers';

    /**
     * @param string $uuid identificatore univoco del cash register (RFC 4122)
     * @param string $pemSerialNumber numero seriale del PEM associato
     * @param string $name nome descrittivo del cash register
     * @param string $mtlsCertificate certificato mTLS (PEM, newline reali)
     * @param string $privateKey chiave privata (PEM, newline reali)
     * @param string $pkcs12 certificato mTLS e chiave privata in formato PKCS#12 (base64)
     * @param string $pkcs12Password password del certificato PKCS#12 (corrisponde al serial number del PEM)
     */
    public function __construct(
        public string $uuid,
        public string $pemSerialNumber,
        public string $name,
        public string $mtlsCertificate,
        public string $privateKey,
        public string $pkcs12 = '',
        public string $pkcs12Password = '',
    ) {
        UuidValidator::assertValid($uuid, 'uuid');
    }

    /**
     * Idrata un CashRegister da un array (decodificato dalla risposta Acube).
     * Converte i newline doppiamente escapati (`\n` letterale) in mtls_certificate
     * e private_key in newline reali.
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
            pemSerialNumber: (string) $data['pem_serial_number'],
            name: (string) $data['name'],
            mtlsCertificate: self::unescapeNewlines((string) ($data['mtls_certificate']['pem']['certificate'] ?? '')),
            privateKey: self::unescapeNewlines((string) ($data['mtls_certificate']['pem']['private_key'] ?? '')),
            pkcs12: (string) ($data['mtls_certificate']['pkcs12'] ?? ''),
            pkcs12Password: (string) ($data['mtls_certificate']['pkcs12_password'] ?? ''),
        );
    }

    /**
     * Serializza il CashRegister in formato Acube.
     *
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'uuid' => $this->uuid,
            'pem_serial_number' => $this->pemSerialNumber,
            'name' => $this->name,
            'mtls_certificate' => [
                'pem' => [
                    'certificate' => $this->mtlsCertificate,
                    'private_key' => $this->privateKey,
                ],
                'pkcs12' => $this->pkcs12,
                'pkcs12_password' => $this->pkcs12Password,
            ],
        ];
    }

    /**
     * Crea un nuovo cash register associato al PEM indicato.
     *
     * @param string $pemSerialNumber numero seriale del PEM già attivato
     * @param string $name nome descrittivo (es. "Cash register first floor")
     *
     * @throws \InvalidArgumentException se pemSerialNumber o name sono vuoti
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return self il cash register appena creato, con certificato mTLS e chiave privata
     */
    public static function create(string $pemSerialNumber, string $name): self
    {
        if ($pemSerialNumber === '') {
            throw new \InvalidArgumentException('pem_serial_number: value cannot be empty');
        }
        if ($name === '') {
            throw new \InvalidArgumentException('name: value cannot be empty');
        }

        $response = self::client()->request('POST', self::PATH, [
            'pem_serial_number' => $pemSerialNumber,
            'name' => $name,
        ]);

        return self::fromArray($response);
    }

    /**
     * Recupera l'elenco dei cash register del merchant autenticato.
     *
     * @param ?string $pemSerialNumber filtro opzionale per numero seriale del PEM associato
     * @param int $page numero di pagina (default 1)
     * @param int $size dimensione della pagina (default 30)
     *
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return PageCashRegisterBasicOutput la pagina di risultati
     */
    public static function list(?string $pemSerialNumber = null, int $page = 1, int $size = 30): PageCashRegisterBasicOutput
    {
        $query = ['page' => $page, 'size' => $size];
        if ($pemSerialNumber !== null) {
            $query['pem_id'] = $pemSerialNumber;
        }

        $response = self::client()->request('GET', self::PATH . '?' . http_build_query($query));

        return PageCashRegisterBasicOutput::fromArray($response);
    }

    /**
     * Recupera un cash register tramite il suo UUID.
     *
     * @param string $uuid identificatore del cash register (RFC 4122)
     *
     * @throws \InvalidArgumentException se l'UUID è malformato
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return CashRegisterBasicOutput il cash register
     */
    public static function get(string $uuid): CashRegisterBasicOutput
    {
        UuidValidator::assertValid($uuid, 'id');

        $response = self::client()->request('GET', self::PATH . '/' . rawurlencode($uuid));

        return CashRegisterBasicOutput::fromArray($response);
    }

    /**
     * Aggiorna il nome descrittivo di un cash register.
     *
     * @param string $uuid identificatore del cash register (RFC 4122)
     * @param string $name nuovo nome descrittivo
     *
     * @throws \InvalidArgumentException se l'UUID è malformato o name è vuoto
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return CashRegisterBasicOutput il cash register aggiornato
     */
    public static function update(string $uuid, string $name): CashRegisterBasicOutput
    {
        UuidValidator::assertValid($uuid, 'id');
        if ($name === '') {
            throw new \InvalidArgumentException('name: value cannot be empty');
        }

        $response = self::client()->request('PATCH', self::PATH . '/' . rawurlencode($uuid), ['name' => $name]);

        return CashRegisterBasicOutput::fromArray($response);
    }

    /**
     * Converte i newline doppiamente escapati (`\n` letterale, due caratteri) in newline reali.
     *
     * @param string $value la stringa grezza ricevuta da Acube
     *
     * @return string la stringa con newline reali
     */
    private static function unescapeNewlines(string $value): string
    {
        return str_replace('\n', "\n", $value);
    }
}
