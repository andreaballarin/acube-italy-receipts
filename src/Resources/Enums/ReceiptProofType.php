<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources\Enums;

/** Tipo di prova d'acquisto usata al posto del serial number del dispositivo originale. */
enum ReceiptProofType: string
{
    case POS = 'POS';
    case VR = 'VR';
    case ND = 'ND';
}
