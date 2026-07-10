<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Stato della lotteria degli scontrini per il PEM (LotteryTelemetry della spec). */
final class LotteryTelemetry extends Model
{
    /**
     * @param ?TransmissionAttemptInfo $lastTransmission ultimo tentativo di trasmissione del file Lotteria
     * @param ?LotterySecretRequestInfo $secretRequest ultima richiesta di codice segreto alla Lotteria
     */
    public function __construct(
        public ?TransmissionAttemptInfo $lastTransmission = null,
        public ?LotterySecretRequestInfo $secretRequest = null,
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
            lastTransmission: isset($data['last_transmission'])
                ? TransmissionAttemptInfo::fromArray((array) $data['last_transmission'])
                : null,
            secretRequest: isset($data['secret_request'])
                ? LotterySecretRequestInfo::fromArray((array) $data['secret_request'])
                : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'last_transmission' => $this->lastTransmission?->toArray(),
            'secret_request' => $this->secretRequest?->toArray(),
        ];
    }
}
