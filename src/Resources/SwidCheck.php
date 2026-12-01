<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\SwidStatus;

/** Risultato della verifica runtime SWID di un componente (SwidCheck della spec, MF1). */
final class SwidCheck extends Model
{
    /**
     * @param string $component nome del componente
     * @param SwidStatus $status stato di verifica SWID
     * @param ?string $checkedAt data/ora della verifica (ISO 8601), nullable
     * @param ?string $tagId tag ID del componente
     * @param ?string $systemTagId tag ID di sistema
     * @param SwidMismatch[] $mismatches elenco delle difformità rilevate
     */
    public function __construct(
        public string $component,
        public SwidStatus $status,
        public ?string $checkedAt = null,
        public ?string $tagId = null,
        public ?string $systemTagId = null,
        /** @var SwidMismatch[] */
        public array $mismatches = [],
    ) {}

    #[\Override]
    public static function fromArray(array $data): static
    {
        return new self(
            component: (string) $data['component'],
            status: SwidStatus::from((string) $data['status']),
            checkedAt: isset($data['checked_at']) ? (string) $data['checked_at'] : null,
            tagId: isset($data['tag_id']) ? (string) $data['tag_id'] : null,
            systemTagId: isset($data['system_tag_id']) ? (string) $data['system_tag_id'] : null,
            mismatches: array_map(
                static fn (mixed $m): SwidMismatch => SwidMismatch::fromArray((array) $m),
                (array) ($data['mismatches'] ?? []),
            ),
        );
    }

    #[\Override]
    public function toArray(): array
    {
        return [
            'component' => $this->component,
            'tag_id' => $this->tagId,
            'system_tag_id' => $this->systemTagId,
            'status' => $this->status->value,
            'checked_at' => $this->checkedAt,
            'mismatches' => array_map(static fn (SwidMismatch $m): array => $m->toArray(), $this->mismatches),
        ];
    }
}
