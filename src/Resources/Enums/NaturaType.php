<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources\Enums;

/** Codici Natura IVA (N1-N6), usati al posto di un'aliquota IVA per operazioni esenti/non imponibili. */
enum NaturaType: string
{
    case N1 = 'N1';
    case N2 = 'N2';
    case N3 = 'N3';
    case N4 = 'N4';
    case N5 = 'N5';
    case N6 = 'N6';
}
