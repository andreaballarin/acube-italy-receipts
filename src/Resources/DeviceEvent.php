<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\ApiResource;
use AndreaBallarin\ACubeItalyReceipts\Internal\UuidValidator;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\DeviceEventStatus;

/**
 * Evento dispositivo / segnalazione di un PEM o PEL (DeviceEventOutput MF1 / DeviceEvent.DeviceEventOutput MF2).
 *
 * `listForPem()` e `getForPem()` chiamano `/v1/mf1/pems/{serial_number}/device-events*`.
 * `list()` e `get()` chiamano `/v1/mf2/device-events*` (Supplier JWT).
 */
final class DeviceEvent extends ApiResource
{
    private const string MF1_LIST_PATH_FORMAT = '/v1/mf1/pems/%s/device-events';
    private const string MF1_GET_PATH_FORMAT = '/v1/mf1/pems/%s/device-events/%s';
    private const string MF2_LIST_PATH = '/v1/mf2/device-events';
    private const string MF2_GET_PATH_FORMAT = '/v1/mf2/device-events/%s';

    /**
     * @param string $uuid identificatore univoco dell'evento (cambia tra stato pending e received)
     * @param string $code codice segnalazione (da "01" a "07")
     * @param string $datetime data/ora dell'evento (ISO 8601)
     * @param ?DeviceEventStatus $status stato verso AdE (MF1: pending..error; MF2: ok/warning/error o null)
     * @param ?string $transmissionUuid UUID della trasmissione verso AdE, null finché non trasmesso
     * @param ?int $occurrences numero di occorrenze
     * @param ?string $startedAt inizio del malfunzionamento
     * @param ?string $restoredAt ripristino del malfunzionamento
     * @param ?int $operations operazioni registrate durante il malfunzionamento
     * @param ?string $version versione installata (per aggiornamenti software, codice "01")
     * @param ?string $serialNumber seriale del PEM (popolato in MF2 per eventi PEM, null per eventi PEL o MF1)
     */
    public function __construct(
        public string $uuid,
        public string $code,
        public string $datetime,
        public ?DeviceEventStatus $status = null,
        public ?string $transmissionUuid = null,
        public ?int $occurrences = null,
        public ?string $startedAt = null,
        public ?string $restoredAt = null,
        public ?int $operations = null,
        public ?string $version = null,
        public ?string $serialNumber = null,
    ) {
        UuidValidator::assertValid($uuid, 'uuid');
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
            uuid: (string) $data['uuid'],
            code: (string) $data['code'],
            datetime: (string) $data['datetime'],
            status: isset($data['status']) ? DeviceEventStatus::from((string) $data['status']) : null,
            transmissionUuid: isset($data['transmission_uuid']) ? (string) $data['transmission_uuid'] : null,
            occurrences: isset($data['occurrences']) ? (int) $data['occurrences'] : null,
            startedAt: isset($data['started_at']) ? (string) $data['started_at'] : null,
            restoredAt: isset($data['restored_at']) ? (string) $data['restored_at'] : null,
            operations: isset($data['operations']) ? (int) $data['operations'] : null,
            version: isset($data['version']) ? (string) $data['version'] : null,
            serialNumber: isset($data['serial_number']) ? (string) $data['serial_number'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'uuid' => $this->uuid,
            'code' => $this->code,
            'datetime' => $this->datetime,
            'occurrences' => $this->occurrences,
            'started_at' => $this->startedAt,
            'restored_at' => $this->restoredAt,
            'operations' => $this->operations,
            'version' => $this->version,
            'serial_number' => $this->serialNumber,
            'status' => $this->status?->value,
            'transmission_uuid' => $this->transmissionUuid,
        ];
    }

    /**
     * Elenca gli eventi dispositivo di un PEM (MF1).
     *
     * @param string $serialNumber numero seriale del PEM
     * @param ?bool $sentToMf2 filtro: true per inviati a MF2, false per pending sul PEM
     * @param int $page numero di pagina (default 1)
     * @param int $size dimensione pagina (default 30)
     * @param ?string $code filtro per codice evento (es. "02")
     * @param ?string $occurredAtBefore filtro occurred_at[before]
     * @param ?string $occurredAtStrictlyBefore filtro occurred_at[strictly_before]
     * @param ?string $occurredAtAfter filtro occurred_at[after]
     * @param ?string $occurredAtStrictlyAfter filtro occurred_at[strictly_after]
     *
     * @return PaginatedResponseDeviceEvent
     */
    public static function listForPem(
        string $serialNumber,
        ?bool $sentToMf2 = null,
        int $page = 1,
        int $size = 30,
        ?string $code = null,
        ?string $occurredAtBefore = null,
        ?string $occurredAtStrictlyBefore = null,
        ?string $occurredAtAfter = null,
        ?string $occurredAtStrictlyAfter = null,
    ): PaginatedResponseDeviceEvent {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }

        $query = ['page' => $page, 'size' => $size];
        if ($sentToMf2 !== null) {
            $query['sent_to_mf2'] = $sentToMf2 ? 'true' : 'false';
        }
        if ($code !== null) {
            $query['code'] = $code;
        }
        $occurredAt = array_filter([
            'before' => $occurredAtBefore,
            'strictly_before' => $occurredAtStrictlyBefore,
            'after' => $occurredAtAfter,
            'strictly_after' => $occurredAtStrictlyAfter,
        ], static fn (?string $v): bool => $v !== null);
        if ($occurredAt !== []) {
            $query['occurred_at'] = $occurredAt;
        }

        $path = sprintf(self::MF1_LIST_PATH_FORMAT, rawurlencode($serialNumber)) . '?' . http_build_query($query);
        $response = self::client()->request('GET', $path);

        return PaginatedResponseDeviceEvent::fromArray($response);
    }

    /**
     * Recupera un evento dispositivo di un PEM tramite UUID (MF1).
     */
    public static function getForPem(string $serialNumber, string $uuid): self
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }
        UuidValidator::assertValid($uuid, 'uuid');

        $response = self::client()->request(
            'GET',
            sprintf(self::MF1_GET_PATH_FORMAT, rawurlencode($serialNumber), rawurlencode($uuid)),
        );

        return self::fromArray($response);
    }

    /**
     * Elenca gli eventi dispositivo del PEL e dei suoi PEM (MF2).
     *
     * @param int $page numero di pagina (default 1)
     * @param int $itemsPerPage elementi per pagina (default 30, max 100)
     * @param ?string $pem filtro per singolo seriale PEM
     * @param ?bool $existsPem filtro: true solo eventi PEM, false solo eventi PEL
     * @param ?string $code filtro per codice evento
     * @param ?string $occurredAtAfter filtro occurred_at[after]
     * @param ?string $occurredAtBefore filtro occurred_at[before]
     * @param ?string $occurredAtStrictlyAfter filtro occurred_at[strictly_after]
     * @param ?string $occurredAtStrictlyBefore filtro occurred_at[strictly_before]
     *
     * @return array<int, self>
     */
    public static function list(
        int $page = 1,
        int $itemsPerPage = 30,
        ?string $pem = null,
        ?bool $existsPem = null,
        ?string $code = null,
        ?string $occurredAtAfter = null,
        ?string $occurredAtBefore = null,
        ?string $occurredAtStrictlyAfter = null,
        ?string $occurredAtStrictlyBefore = null,
    ): array {
        $query = ['page' => $page, 'itemsPerPage' => $itemsPerPage];
        if ($pem !== null) {
            $query['pem'] = $pem;
        }
        if ($existsPem !== null) {
            $query['exists'] = ['pem' => $existsPem ? 'true' : 'false'];
        }
        if ($code !== null) {
            $query['code'] = $code;
        }
        $occurredAt = array_filter([
            'after' => $occurredAtAfter,
            'before' => $occurredAtBefore,
            'strictly_after' => $occurredAtStrictlyAfter,
            'strictly_before' => $occurredAtStrictlyBefore,
        ], static fn (?string $v): bool => $v !== null);
        if ($occurredAt !== []) {
            $query['occurred_at'] = $occurredAt;
        }

        $response = self::client()->request('GET', self::MF2_LIST_PATH . '?' . http_build_query($query));

        return array_map(
            static fn (mixed $item): self => self::fromArray((array) $item),
            $response,
        );
    }

    /**
     * Recupera un evento dispositivo tramite UUID (MF2).
     */
    public static function get(string $uuid): self
    {
        UuidValidator::assertValid($uuid, 'uuid');

        $response = self::client()->request('GET', sprintf(self::MF2_GET_PATH_FORMAT, rawurlencode($uuid)));

        return self::fromArray($response);
    }
}
