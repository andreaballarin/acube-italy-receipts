<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources\Enums;

/** Aliquote IVA valide, espresse come stringa (es. "22.00"). */
enum VatRateEnum: string
{
    case Rate2_00 = '2.00';
    case Rate4_00 = '4.00';
    case Rate5_00 = '5.00';
    case Rate6_40 = '6.40';
    case Rate7_00 = '7.00';
    case Rate7_30 = '7.30';
    case Rate7_50 = '7.50';
    case Rate7_65 = '7.65';
    case Rate7_95 = '7.95';
    case Rate8_30 = '8.30';
    case Rate8_50 = '8.50';
    case Rate8_80 = '8.80';
    case Rate9_50 = '9.50';
    case Rate10_00 = '10.00';
    case Rate12_30 = '12.30';
}
