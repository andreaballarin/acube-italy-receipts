<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources\Enums;

/** Aliquote IVA valide, espresse come stringa (es. "22.00"). */
enum VatRateEnum: string
{
    case Rate4_00 = '4.00';
    case Rate5_00 = '5.00';
    case Rate10_00 = '10.00';
    case Rate22_00 = '22.00';
}
