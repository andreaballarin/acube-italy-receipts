<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Informazioni sul software installato sul PEM (SoftwareTelemetryInfo della spec). */
final class SoftwareTelemetryInfo extends Model
{
    /**
     * @param ?string $code codice breve della soluzione software (es. "ERCPTS")
     * @param ?string $name nome leggibile della soluzione software
     * @param ?string $approvalReference riferimento di approvazione del software
     * @param ?SoftwareVersionInfo $versionInfo versione attualmente installata
     */
    public function __construct(
        public ?string $code = null,
        public ?string $name = null,
        public ?string $approvalReference = null,
        public ?SoftwareVersionInfo $versionInfo = null,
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
            code: isset($data['code']) ? (string) $data['code'] : null,
            name: isset($data['name']) ? (string) $data['name'] : null,
            approvalReference: isset($data['approval_reference']) ? (string) $data['approval_reference'] : null,
            versionInfo: isset($data['version_info']) ? SoftwareVersionInfo::fromArray((array) $data['version_info']) : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'approval_reference' => $this->approvalReference,
            'version_info' => $this->versionInfo?->toArray(),
        ];
    }
}
