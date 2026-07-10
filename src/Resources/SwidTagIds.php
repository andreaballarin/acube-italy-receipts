<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Identificatori SWID (Software Identifier) del software installato (SwidTagIds della spec). */
final class SwidTagIds extends Model
{
    /**
     * @param string $system SWID tag dell'intero sistema
     * @param string $pem SWID tag del modulo PEM
     * @param string $pel SWID tag del modulo PEL
     */
    public function __construct(
        public string $system,
        public string $pem,
        public string $pel,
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
            system: (string) $data['system'],
            pem: (string) $data['pem'],
            pel: (string) $data['pel'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'system' => $this->system,
            'pem' => $this->pem,
            'pel' => $this->pel,
        ];
    }
}
