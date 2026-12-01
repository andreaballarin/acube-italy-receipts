<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources\Enums;

/**
 * Stato di avanzamento di un evento dispositivo o periodo di inattività verso AdE
 * (DeviceEventStatus della spec).
 */
enum DeviceEventStatus: string
{
    case Pending = 'pending';
    case Received = 'received';
    case Transmitted = 'transmitted';
    case Ok = 'ok';
    case Warning = 'warning';
    case Error = 'error';
}
