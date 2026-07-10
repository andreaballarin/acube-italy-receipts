<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\Model;

/** Stato di telemetria completo di un PEM (TelemetryOutput della spec). */
final class TelemetryOutput extends Model
{
    /**
     * @param string $pemId identificatore univoco del PEM (estratto dal certificato client)
     * @param string $pemStatus stato operativo corrente del PEM
     * @param MerchantInfo $merchant informazioni sul merchant
     * @param SupplierInfo $supplier informazioni sul supplier
     * @param SoftwareTelemetryInfo $software informazioni sul software installato
     * @param LotteryTelemetry $lottery stato della lotteria degli scontrini
     * @param ?string $pemStatusChangedAt data/ora dell'ultimo cambio di stato (ISO 8601)
     * @param ?string $lastCommunicationAt data/ora dell'ultima comunicazione con MF2 (ISO 8601)
     * @param ?PendingReceiptsInfo $pendingReceipts scontrini non ancora trasmessi a MF2
     * @param ?TransmissionAttemptInfo $lastReceiptTransmission ultimo tentativo di invio scontrino a MF2
     * @param ?MessageInfo $lastMessageFromMf2 ultimo messaggio ricevuto da MF2
     * @param ?TransmissionAttemptInfo $adeCorrispettiviTransmission ultimo tentativo di trasmissione Corrispettivi verso ADE
     * @param ?MessageInfo $lastMessageFromAde ultimo messaggio ricevuto da ADE
     */
    public function __construct(
        public string $pemId,
        public string $pemStatus,
        public MerchantInfo $merchant,
        public SupplierInfo $supplier,
        public SoftwareTelemetryInfo $software,
        public LotteryTelemetry $lottery,
        public ?string $pemStatusChangedAt = null,
        public ?string $lastCommunicationAt = null,
        public ?PendingReceiptsInfo $pendingReceipts = null,
        public ?TransmissionAttemptInfo $lastReceiptTransmission = null,
        public ?MessageInfo $lastMessageFromMf2 = null,
        public ?TransmissionAttemptInfo $adeCorrispettiviTransmission = null,
        public ?MessageInfo $lastMessageFromAde = null,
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
            pemId: (string) $data['pem_id'],
            pemStatus: (string) $data['pem_status'],
            merchant: MerchantInfo::fromArray((array) $data['merchant']),
            supplier: SupplierInfo::fromArray((array) $data['supplier']),
            software: SoftwareTelemetryInfo::fromArray((array) $data['software']),
            lottery: LotteryTelemetry::fromArray((array) $data['lottery']),
            pemStatusChangedAt: isset($data['pem_status_changed_at']) ? (string) $data['pem_status_changed_at'] : null,
            lastCommunicationAt: isset($data['last_communication_at']) ? (string) $data['last_communication_at'] : null,
            pendingReceipts: isset($data['pending_receipts'])
                ? PendingReceiptsInfo::fromArray((array) $data['pending_receipts'])
                : null,
            lastReceiptTransmission: isset($data['last_receipt_transmission'])
                ? TransmissionAttemptInfo::fromArray((array) $data['last_receipt_transmission'])
                : null,
            lastMessageFromMf2: isset($data['last_message_from_mf2'])
                ? MessageInfo::fromArray((array) $data['last_message_from_mf2'])
                : null,
            adeCorrispettiviTransmission: isset($data['ade_corrispettivi_transmission'])
                ? TransmissionAttemptInfo::fromArray((array) $data['ade_corrispettivi_transmission'])
                : null,
            lastMessageFromAde: isset($data['last_message_from_ade'])
                ? MessageInfo::fromArray((array) $data['last_message_from_ade'])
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
            'pem_id' => $this->pemId,
            'pem_status' => $this->pemStatus,
            'pem_status_changed_at' => $this->pemStatusChangedAt,
            'merchant' => $this->merchant->toArray(),
            'supplier' => $this->supplier->toArray(),
            'software' => $this->software->toArray(),
            'last_communication_at' => $this->lastCommunicationAt,
            'pending_receipts' => $this->pendingReceipts?->toArray(),
            'last_receipt_transmission' => $this->lastReceiptTransmission?->toArray(),
            'last_message_from_mf2' => $this->lastMessageFromMf2?->toArray(),
            'ade_corrispettivi_transmission' => $this->adeCorrispettiviTransmission?->toArray(),
            'last_message_from_ade' => $this->lastMessageFromAde?->toArray(),
            'lottery' => $this->lottery->toArray(),
        ];
    }
}
