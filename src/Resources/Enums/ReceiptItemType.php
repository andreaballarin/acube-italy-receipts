<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources\Enums;

/** Tipo di riga su uno scontrino (bene o servizio). */
enum ReceiptItemType: string
{
    case Goods = 'goods';
    case Service = 'service';
}
