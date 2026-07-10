<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources\Enums;

/** Motivo per cui un PEM viene comunicato come offline. */
enum PemOfflineReason: string
{
    case SoftwareProblems = 'pem-software-problems';
    case HardwareProblems = 'pem-hardware-problems';
}
