<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources\Enums;

/**
 * Esito dell'Agenzia delle Entrate per un file trasmesso (Mf2ReportStatus della spec).
 */
enum Mf2ReportStatus: string
{
    case Ok = 'ok';
    case Warning = 'warning';
    case Error = 'error';
}
