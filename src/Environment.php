<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts;

/**
 * Ambiente di esecuzione per l'API Acube eReceipts.
 * Determina la base URL utilizzata per le richieste HTTP.
 */
enum Environment
{
    /** Ambiente di test/sviluppo */
    case Sandbox;

    /** Ambiente di produzione */
    case Production;
}
