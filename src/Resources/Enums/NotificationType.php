<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources\Enums;

/** Tipo di una notifica di sistema. */
enum NotificationType: string
{
    case InternalCommunicationFailure = 'INTERNAL_COMMUNICATION_FAILURE';
    case StatusOffline = 'STATUS_OFFLINE';
    case StatusOnline = 'STATUS_ONLINE';
    case InternalCommunicationRestored = 'INTERNAL_COMMUNICATION_RESTORED';
}
