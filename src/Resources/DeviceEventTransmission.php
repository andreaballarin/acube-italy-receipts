<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\ApiResource;
use AndreaBallarin\ACubeItalyReceipts\Internal\UuidValidator;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\Mf2ReportStatus;

/**
 * Trasmissione di eventi dispositivo (segnalazioni) verso AdE
 * (DeviceEventTransmissionOutput MF1 / DeviceEventTransmission.DeviceEventTransmissionOutput MF2).
 */
final class DeviceEventTransmission extends ApiResource
{
    private const string MF1_LIST_PATH_FORMAT = '/v1/mf1/pems/%s/device-event-transmissions';
    private const string MF1_GET_PATH_FORMAT = '/v1/mf1/pems/%s/device-event-transmissions/%s';
    private const string MF1_DOWNLOAD_PATH_FORMAT = '/v1/mf1/pems/%s/device-event-transmissions/%s/download';
    private const string MF1_RESULT_PATH_FORMAT = '/v1/mf1/pems/%s/device-event-transmissions/%s/result';
    private const string MF2_LIST_PATH = '/v1/mf2/device-event-transmissions';
    private const string MF2_GET_PATH_FORMAT = '/v1/mf2/device-event-transmissions/%s';
    private const string MF2_DOWNLOAD_PATH_FORMAT = '/v1/mf2/device-event-transmissions/%s/download';
    private const string MF2_RESULT_PATH_FORMAT = '/v1/mf2/device-event-transmissions/%s/result';

    /**
     * @param string $uuid identificatore univoco della trasmissione
     * @param string $scheduledAt data/ora di creazione del file (ISO 8601)
     * @param ?Mf2ReportStatus $status esito AdE (ok, warning, error), null finché non disponibile
     * @param ?string $completedAt data/ora di completamento trasmissione, null finché non disponibile
     * @param ?string $serialNumber seriale del PEM (popolato in MF2 per trasmissioni PEM, null per PEL o MF1)
     */
    public function __construct(
        public string $uuid,
        public string $scheduledAt,
        public ?Mf2ReportStatus $status = null,
        public ?string $completedAt = null,
        public ?string $serialNumber = null,
    ) {
        UuidValidator::assertValid($uuid, 'uuid');
    }

    #[\Override]
    public static function fromArray(array $data): static
    {
        return new self(
            uuid: (string) $data['uuid'],
            scheduledAt: (string) $data['scheduled_at'],
            status: isset($data['status']) ? Mf2ReportStatus::from((string) $data['status']) : null,
            completedAt: isset($data['completed_at']) ? (string) $data['completed_at'] : null,
            serialNumber: isset($data['serial_number']) ? (string) $data['serial_number'] : null,
        );
    }

    #[\Override]
    public function toArray(): array
    {
        return [
            'uuid' => $this->uuid,
            'serial_number' => $this->serialNumber,
            'scheduled_at' => $this->scheduledAt,
            'status' => $this->status?->value,
            'completed_at' => $this->completedAt,
        ];
    }

    /**
     * Elenca le trasmissioni di eventi dispositivo di un PEM (MF1).
     */
    public static function listForPem(
        string $serialNumber,
        int $page = 1,
        int $size = 30,
        ?Mf2ReportStatus $status = null,
        ?string $scheduledAtBefore = null,
        ?string $scheduledAtStrictlyBefore = null,
        ?string $scheduledAtAfter = null,
        ?string $scheduledAtStrictlyAfter = null,
    ): PaginatedResponseDeviceEventTransmission {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }

        $query = ['page' => $page, 'size' => $size];
        if ($status !== null) {
            $query['status'] = $status->value;
        }
        $scheduledAt = array_filter([
            'before' => $scheduledAtBefore,
            'strictly_before' => $scheduledAtStrictlyBefore,
            'after' => $scheduledAtAfter,
            'strictly_after' => $scheduledAtStrictlyAfter,
        ], static fn (?string $v): bool => $v !== null);
        if ($scheduledAt !== []) {
            $query['scheduled_at'] = $scheduledAt;
        }

        $path = sprintf(self::MF1_LIST_PATH_FORMAT, rawurlencode($serialNumber)) . '?' . http_build_query($query);
        $response = self::client()->request('GET', $path);

        return PaginatedResponseDeviceEventTransmission::fromArray($response);
    }

    /**
     * Recupera una trasmissione di eventi dispositivo di un PEM (MF1).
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
     * Scarica l'XML firmato di una trasmissione di eventi dispositivo di un PEM (MF1).
     */
    public static function downloadForPem(string $serialNumber, string $uuid): string
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }
        UuidValidator::assertValid($uuid, 'uuid');

        $result = self::client()->requestRaw(
            'GET',
            sprintf(self::MF1_DOWNLOAD_PATH_FORMAT, rawurlencode($serialNumber), rawurlencode($uuid)),
        );

        return $result['body'];
    }

    /**
     * Scarica l'XML dell'esito AdE di una trasmissione di eventi dispositivo di un PEM (MF1).
     */
    public static function downloadResultForPem(string $serialNumber, string $uuid): string
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }
        UuidValidator::assertValid($uuid, 'uuid');

        $result = self::client()->requestRaw(
            'GET',
            sprintf(self::MF1_RESULT_PATH_FORMAT, rawurlencode($serialNumber), rawurlencode($uuid)),
        );

        return $result['body'];
    }

    /**
     * Elenca le trasmissioni di eventi dispositivo del PEL e dei suoi PEM (MF2).
     *
     * @return array<int, self>
     */
    public static function list(
        int $page = 1,
        int $itemsPerPage = 30,
        ?string $pem = null,
        ?bool $existsPem = null,
        ?Mf2ReportStatus $status = null,
        ?string $scheduledAtAfter = null,
        ?string $scheduledAtBefore = null,
        ?string $scheduledAtStrictlyAfter = null,
        ?string $scheduledAtStrictlyBefore = null,
    ): array {
        $query = ['page' => $page, 'itemsPerPage' => $itemsPerPage];
        if ($pem !== null) {
            $query['pem'] = $pem;
        }
        if ($existsPem !== null) {
            $query['exists'] = ['pem' => $existsPem ? 'true' : 'false'];
        }
        if ($status !== null) {
            $query['status'] = $status->value;
        }
        $scheduledAt = array_filter([
            'after' => $scheduledAtAfter,
            'before' => $scheduledAtBefore,
            'strictly_after' => $scheduledAtStrictlyAfter,
            'strictly_before' => $scheduledAtStrictlyBefore,
        ], static fn (?string $v): bool => $v !== null);
        if ($scheduledAt !== []) {
            $query['scheduled_at'] = $scheduledAt;
        }

        $response = self::client()->request('GET', self::MF2_LIST_PATH . '?' . http_build_query($query));

        return array_map(
            static fn (mixed $item): self => self::fromArray((array) $item),
            $response,
        );
    }

    /**
     * Recupera una trasmissione di eventi dispositivo tramite UUID (MF2).
     */
    public static function get(string $uuid): self
    {
        UuidValidator::assertValid($uuid, 'uuid');

        $response = self::client()->request('GET', sprintf(self::MF2_GET_PATH_FORMAT, rawurlencode($uuid)));

        return self::fromArray($response);
    }

    /**
     * Scarica l'XML firmato di una trasmissione di eventi dispositivo (MF2).
     */
    public static function download(string $uuid): string
    {
        UuidValidator::assertValid($uuid, 'uuid');

        $result = self::client()->requestRaw(
            'GET',
            sprintf(self::MF2_DOWNLOAD_PATH_FORMAT, rawurlencode($uuid)),
        );

        return $result['body'];
    }

    /**
     * Scarica l'XML dell'esito AdE di una trasmissione di eventi dispositivo (MF2).
     */
    public static function downloadResult(string $uuid): string
    {
        UuidValidator::assertValid($uuid, 'uuid');

        $result = self::client()->requestRaw(
            'GET',
            sprintf(self::MF2_RESULT_PATH_FORMAT, rawurlencode($uuid)),
        );

        return $result['body'];
    }
}
