<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\ApiResource;
use AndreaBallarin\ACubeItalyReceipts\Internal\UuidValidator;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\NotificationCode;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\NotificationLevel;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\NotificationSource;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\NotificationType;

/**
 * Notifica di sistema (Notification della spec).
 * `list()` richiede mTLS (client con mtlsCertPath configurato, porta 443).
 */
final class Notification extends ApiResource
{
    private const string PATH = '/v1/mf1/notifications';
    private const array VALID_SCOPES = ['global', 'merchant', 'pem'];

    /**
     * @param string $uuid identificatore univoco della notifica (RFC 4122)
     * @param string $message messaggio della notifica
     * @param string $scope ambito della notifica: "global", "merchant" o "pem"
     * @param NotificationType $type tipo della notifica
     * @param NotificationCode $code codice della notifica
     * @param NotificationSource $source origine della notifica
     * @param NotificationLevel $level livello di severità della notifica
     * @param string $createdAt data/ora di creazione della notifica (ISO 8601)
     * @param ?array<string, mixed> $payload dati specifici della notifica
     *
     * @throws \InvalidArgumentException se i dati sono invalidi
     */
    public function __construct(
        public string $uuid,
        public string $message,
        public string $scope,
        public NotificationType $type,
        public NotificationCode $code,
        public NotificationSource $source,
        public NotificationLevel $level,
        public string $createdAt,
        public ?array $payload = null,
    ) {
        UuidValidator::assertValid($uuid, 'uuid');

        if (!in_array($scope, self::VALID_SCOPES, true)) {
            throw new \InvalidArgumentException(
                "scope: must be one of 'global', 'merchant', 'pem', got '{$scope}'",
            );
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
            uuid: (string) $data['uuid'],
            message: (string) $data['message'],
            scope: (string) $data['scope'],
            type: NotificationType::from((string) $data['type']),
            code: NotificationCode::from((string) $data['code']),
            source: NotificationSource::from((string) $data['source']),
            level: NotificationLevel::from((string) $data['level']),
            createdAt: (string) $data['created_at'],
            payload: isset($data['payload']) ? (array) $data['payload'] : null,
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
            'message' => $this->message,
            'scope' => $this->scope,
            'type' => $this->type->value,
            'code' => $this->code->value,
            'source' => $this->source->value,
            'level' => $this->level->value,
            'created_at' => $this->createdAt,
            'payload' => $this->payload,
        ];
    }

    /**
     * Recupera l'elenco delle notifiche di sistema. Richiede mTLS.
     *
     * @param int $page numero di pagina (default 1)
     * @param int $size dimensione della pagina (default 30)
     *
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return PaginatedResponseNotification la pagina di risultati
     */
    public static function list(int $page = 1, int $size = 30): PaginatedResponseNotification
    {
        $query = ['page' => $page, 'size' => $size];

        $response = self::client()->request('GET', self::PATH . '?' . http_build_query($query));

        return PaginatedResponseNotification::fromArray($response);
    }
}
