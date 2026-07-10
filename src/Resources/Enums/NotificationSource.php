<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources\Enums;

/** Origine di una notifica. */
enum NotificationSource: string
{
    case System = 'system';
    case ItalianTaxAuthority = 'Italian Tax Authority';
}
