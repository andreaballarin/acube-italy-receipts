<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources\Enums;

/** Stato operativo corrente del Journal attivo di un PEM. */
enum PEMJournalStatus: string
{
    case Inactive = 'inactive';
    case Open = 'open';
    case Closed = 'closed';
    case Sent = 'sent';
    case Ready = 'ready';
}
