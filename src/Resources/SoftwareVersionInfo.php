<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Versione del software attualmente installato (SoftwareVersionInfo della spec). */
final class SoftwareVersionInfo extends Model
{
    /**
     * @param SwidTagIds $swidTagIds identificatori SWID del software installato
     * @param string $status stato della versione; sempre "active"
     * @param ?string $version versione semantica del software (es. "1.4.2")
     * @param ?string $installedAt data/ora di installazione (ISO 8601)
     *
     * @throws \InvalidArgumentException se status non è "active"
     */
    public function __construct(
        public SwidTagIds $swidTagIds,
        public string $status,
        public ?string $version = null,
        public ?string $installedAt = null,
    ) {
        if ($status !== 'active') {
            throw new \InvalidArgumentException("status: must be 'active', got '{$status}'");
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
            swidTagIds: SwidTagIds::fromArray((array) $data['swid_tag_ids']),
            status: (string) $data['status'],
            version: isset($data['version']) ? (string) $data['version'] : null,
            installedAt: isset($data['installed_at']) ? (string) $data['installed_at'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'version' => $this->version,
            'swid_tag_ids' => $this->swidTagIds->toArray(),
            'installed_at' => $this->installedAt,
            'status' => $this->status,
        ];
    }
}
