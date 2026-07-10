<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Ultimo messaggio ricevuto da MF2/ADE (MessageInfo della spec). */
final class MessageInfo extends Model
{
    /**
     * @param ?string $receivedAt data/ora di ricezione dell'ultimo messaggio (ISO 8601)
     * @param ?string $content payload grezzo del messaggio, come stringa JSON
     */
    public function __construct(
        public ?string $receivedAt = null,
        public ?string $content = null,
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
            receivedAt: isset($data['received_at']) ? (string) $data['received_at'] : null,
            content: isset($data['content']) ? (string) $data['content'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'received_at' => $this->receivedAt,
            'content' => $this->content,
        ];
    }
}
