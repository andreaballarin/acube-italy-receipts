<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Difformità rilevata nella verifica SWID di un file (SwidMismatch della spec, MF1). */
final class SwidMismatch extends Model
{
    /**
     * @param string $file percorso del file difforme
     * @param string $reason motivo: "missing", "modified" o "unexpected"
     * @param ?int $expectedSize dimensione attesa
     * @param ?int $actualSize dimensione rilevata
     * @param ?string $expectedSha256 hash SHA-256 atteso
     * @param ?string $actualSha256 hash SHA-256 rilevato
     */
    public function __construct(
        public string $file,
        public string $reason,
        public ?int $expectedSize = null,
        public ?int $actualSize = null,
        public ?string $expectedSha256 = null,
        public ?string $actualSha256 = null,
    ) {}

    #[\Override]
    public static function fromArray(array $data): static
    {
        return new self(
            file: (string) $data['file'],
            reason: (string) $data['reason'],
            expectedSize: isset($data['expected_size']) ? (int) $data['expected_size'] : null,
            actualSize: isset($data['actual_size']) ? (int) $data['actual_size'] : null,
            expectedSha256: isset($data['expected_sha256']) ? (string) $data['expected_sha256'] : null,
            actualSha256: isset($data['actual_sha256']) ? (string) $data['actual_sha256'] : null,
        );
    }

    #[\Override]
    public function toArray(): array
    {
        return [
            'file' => $this->file,
            'reason' => $this->reason,
            'expected_size' => $this->expectedSize,
            'actual_size' => $this->actualSize,
            'expected_sha256' => $this->expectedSha256,
            'actual_sha256' => $this->actualSha256,
        ];
    }
}
