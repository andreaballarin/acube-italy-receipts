<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources\Enums;

/**
 * Tipo di documento fiscale.
 * Denominiamo il tipo "ritorno/reso" come Refund (non Return) per evitare
 * confusione con la keyword PHP "return".
 */
enum ReceiptType: string
{
    case Sale = 'sale';
    case Refund = 'return'; // nota: il wire format è 'return', la case si chiama Refund
    case Void = 'void';
}
