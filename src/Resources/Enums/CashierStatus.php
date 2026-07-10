<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources\Enums;

/** Stato di un cassiere. */
enum CashierStatus: string
{
    case Active = 'active';
    case Disabled = 'disabled';
}
