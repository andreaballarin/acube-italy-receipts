<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources\Enums;

/** Stato di una richiesta di generazione back-office report (BackofficeReportRequestStatus della spec, MF1). */
enum BackofficeReportRequestStatus: string
{
    case Queued = 'queued';
    case Processed = 'processed';
    case Failed = 'failed';
}
