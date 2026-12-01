<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources\Enums;

/**
 * Motivo di dismissione di un PEM (Pem.PemDiscardInput.reason della spec, mf2).
 */
enum PemDiscardReason: string
{
    case PemHardwareProblems = 'pem-hardware-problems';
    case PemSoftwareProblems = 'pem-software-problems';
    case PemCommunicationProblems = 'pem-communication-problems';
    case PemLifecycleEnd = 'pem-lifecycle-end';
    case ContractTerminated = 'contract-terminated';
    case IntegrityFailure = 'integrity-failure';
    case PemInactivity = 'pem-inactivity';
    case Other = 'other';
}
