<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources\Enums;

/** Stato di un documento fiscale. */
enum ReceiptStatus: string
{
    case Ready = 'ready';    // documento pronto (non ancora inviato al fisco)
    case Sent = 'sent';      // documento inviato al fisco
}
