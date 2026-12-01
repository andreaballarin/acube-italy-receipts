<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources\Enums;

/** Tipologia di back-office report (BackofficeReportType della spec, MF1). */
enum BackofficeReportType: string
{
    case JournalClosure = 'journal_closure';
    case JournalReading = 'journal_reading';
    case Diagnostics = 'diagnostics';
    case Details = 'details';
    case Summary = 'summary';
    case MaintenanceOperations = 'maintenance_operations';
}
