<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\ApiResource;
use AndreaBallarin\ACubeItalyReceipts\Internal\UuidValidator;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\DeviceEventStatus;

/**
 * Periodo di inattività di un PEM (InactivityPeriodOutput MF1 / PemInactivityPeriod.PemInactivityPeriodOutput MF2).
 *
 * `listForPem()` e `getForPem()` chiamano `/v1/mf1/pems/{serial_number}/inactivity-periods*`.
 * `list()` e `get()` chiamano `/v1/mf2/inactivity-periods*` (Supplier JWT).
 */
final class InactivityPeriod extends ApiResource
{
    private const string MF1_LIST_PATH_FORMAT = '/v1/mf1/pems/%s/inactivity-periods';
    private const string MF1_GET_PATH_FORMAT = '/v1/mf1/pems/%s/inactivity-periods/%s';
    private const string MF2_LIST_PATH = '/v1/mf2/inactivity-periods';
    private const string MF2_GET_PATH_FORMAT = '/v1/mf2/inactivity-periods/%s';

    /**
     * @param string $uuid identificatore univoco (cambia al passaggio da pending a received)
     * @param string $startsAt data/ora di inizio inattività (ISO 8601)
     * @param string $endsAt data/ora di fine inattività (ISO 8601)
     * @param ?DeviceEventStatus $status stato verso AdE (MF1: pending..error; MF2: ok/warning/error o null)
     * @param ?string $transmissionUuid UUID della trasmissione verso AdE, null finché non trasmesso
     * @param ?string $serialNumber seriale del PEM (popolato in MF2)
     */
    public function __construct(
        public string $uuid,
        public string $startsAt,
        public string $endsAt,
        public ?DeviceEventStatus $status = null,
        public ?string $transmissionUuid = null,
        public ?string $serialNumber = null,
    ) {
        UuidValidator::assertValid($uuid, 'uuid');
    }

    #[\Override]
    public static function fromArray(array $data): static
    {
        return new self(
            uuid: (string) $data['uuid'],
            startsAt: (string) $data['starts_at'],
            endsAt: (string) $data['ends_at'],
            status: isset($data['status']) ? DeviceEventStatus::from((string) $data['status']) : null,
            transmissionUuid: isset($data['transmission_uuid']) ? (string) $data['transmission_uuid'] : null,
            serialNumber: isset($data['serial_number']) ? (string) $data['serial_number'] : null,
        );
    }

    #[\Override]
    public function toArray(): array
    {
        return [
            'uuid' => $this->uuid,
            'starts_at' => $this->startsAt,
            'ends_at' => $this->endsAt,
            'serial_number' => $this->serialNumber,
            'status' => $this->status?->value,
            'transmission_uuid' => $this->transmissionUuid,
        ];
    }

    /**
     * Elenca i periodi di inattività di un PEM (MF1).
     */
    public static function listForPem(
        string $serialNumber,
        ?bool $sentToMf2 = null,
        int $page = 1,
        int $size = 30,
        ?string $startsAtBefore = null,
        ?string $startsAtStrictlyBefore = null,
        ?string $startsAtAfter = null,
        ?string $startsAtStrictlyAfter = null,
    ): PaginatedResponseInactivityPeriod {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }

        $query = ['page' => $page, 'size' => $size];
        if ($sentToMf2 !== null) {
            $query['sent_to_mf2'] = $sentToMf2 ? 'true' : 'false';
        }
        $startsAt = array_filter([
            'before' => $startsAtBefore,
            'strictly_before' => $startsAtStrictlyBefore,
            'after' => $startsAtAfter,
            'strictly_after' => $startsAtStrictlyAfter,
        ], static fn (?string $v): bool => $v !== null);
        if ($startsAt !== []) {
            $query['starts_at'] = $startsAt;
        }

        $path = sprintf(self::MF1_LIST_PATH_FORMAT, rawurlencode($serialNumber)) . '?' . http_build_query($query);
        $response = self::client()->request('GET', $path);

        return PaginatedResponseInactivityPeriod::fromArray($response);
    }

    /**
     * Recupera un periodo di inattività di un PEM tramite UUID (MF1).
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
     * Elenca i periodi di inattività dei PEM (MF2).
     *
     * @return array<int, self>
     */
    public static function list(
        int $page = 1,
        int $itemsPerPage = 30,
        ?string $pem = null,
        ?string $startsAtAfter = null,
        ?string $startsAtBefore = null,
        ?string $startsAtStrictlyAfter = null,
        ?string $startsAtStrictlyBefore = null,
    ): array {
        $query = ['page' => $page, 'itemsPerPage' => $itemsPerPage];
        if ($pem !== null) {
            $query['pem'] = $pem;
        }
        $startsAt = array_filter([
            'after' => $startsAtAfter,
            'before' => $startsAtBefore,
            'strictly_after' => $startsAtStrictlyAfter,
            'strictly_before' => $startsAtStrictlyBefore,
        ], static fn (?string $v): bool => $v !== null);
        if ($startsAt !== []) {
            $query['starts_at'] = $startsAt;
        }

        $response = self::client()->request('GET', self::MF2_LIST_PATH . '?' . http_build_query($query));

        return array_map(
            static fn (mixed $item): self => self::fromArray((array) $item),
            $response,
        );
    }

    /**
     * Recupera un periodo di inattività tramite UUID (MF2).
     */
    public static function get(string $uuid): self
    {
        UuidValidator::assertValid($uuid, 'uuid');

        $response = self::client()->request('GET', sprintf(self::MF2_GET_PATH_FORMAT, rawurlencode($uuid)));

        return self::fromArray($response);
    }
}
