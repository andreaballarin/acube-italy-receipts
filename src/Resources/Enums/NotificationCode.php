<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources\Enums;

/** Codice di una notifica di sistema. */
enum NotificationCode: string
{
    case SysI01 = 'SYS-I-01';
    case SysI02 = 'SYS-I-02';
    case SysW01 = 'SYS-W-01';
    case SysC01 = 'SYS-C-01';
}
