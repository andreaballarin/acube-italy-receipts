<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\ApiResource;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\SwidComponent;

/**
 * Stato di verifica del software installato (SWID) di un PEM (SwidStatusOutput della spec, MF1).
 *
 * `Swid::status()` chiama `GET /v1/mf1/pems/{serial_number}/swid`.
 * `Swid::downloadComponent()` chiama `GET /v1/mf1/pems/{serial_number}/swid/{component}`.
 */
final class Swid extends ApiResource
{
    private const string STATUS_PATH_FORMAT = '/v1/mf1/pems/%s/swid';
    private const string COMPONENT_PATH_FORMAT = '/v1/mf1/pems/%s/swid/%s';

    /**
     * @param ?string $systemTagId tag ID di sistema della soluzione
     * @param SwidCheck[] $components stato di verifica per ciascun componente
     */
    public function __construct(
        public ?string $systemTagId,
        /** @var SwidCheck[] */
        public array $components,
    ) {}

    #[\Override]
    public static function fromArray(array $data): static
    {
        return new self(
            systemTagId: isset($data['system_tag_id']) ? (string) $data['system_tag_id'] : null,
            components: array_map(
                static fn (mixed $c): SwidCheck => SwidCheck::fromArray((array) $c),
                (array) ($data['components'] ?? []),
            ),
        );
    }

    #[\Override]
    public function toArray(): array
    {
        return [
            'system_tag_id' => $this->systemTagId,
            'components' => array_map(static fn (SwidCheck $c): array => $c->toArray(), $this->components),
        ];
    }

    /**
     * Recupera lo stato di verifica SWID della soluzione per un PEM.
     */
    public static function status(string $serialNumber): self
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }

        $response = self::client()->request('GET', sprintf(self::STATUS_PATH_FORMAT, rawurlencode($serialNumber)));

        return self::fromArray($response);
    }

    /**
     * Scarica l'XML SWID runtime di un componente della soluzione.
     */
    public static function downloadComponent(string $serialNumber, SwidComponent $component): string
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }

        $result = self::client()->requestRaw(
            'GET',
            sprintf(self::COMPONENT_PATH_FORMAT, rawurlencode($serialNumber), rawurlencode($component->value)),
        );

        return $result['body'];
    }
}
