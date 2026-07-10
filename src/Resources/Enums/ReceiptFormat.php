<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources\Enums;

/** Formato di stampa dello scontrino, configurabile a livello di PEM (mf2). */
enum ReceiptFormat: string
{
    case Standard = 'standard';
    case Narrow = 'narrow';
}
