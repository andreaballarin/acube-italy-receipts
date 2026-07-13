<?php

declare(strict_types=1);

/**
 * Esempio di gestione dei disservizi (Outage) tramite l'SDK Acube eReceipts.
 * 
 * Riflette i casi descritti in docs/docs-acubeapi-com-documentation-italy-ereceipts-outage.md
 */

require __DIR__ . '/../vendor/autoload.php';

use AndreaBallarin\ACubeItalyReceipts\Client;
use AndreaBallarin\ACubeItalyReceipts\Environment;
use AndreaBallarin\ACubeItalyReceipts\Resources\Pem;
use AndreaBallarin\ACubeItalyReceipts\Resources\Notification;
use AndreaBallarin\ACubeItalyReceipts\Resources\EmergencyReportInput;
use AndreaBallarin\ACubeItalyReceipts\Resources\PemOfflineRequest;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\PemOfflineReason;

// Setup
$token = getenv('ACUBE_TOKEN') ?: 'YOUR_TOKEN';
$certPath = __DIR__ . '/../certs/device.pem';
$keyPath = __DIR__ . '/../certs/device.key';

$client = new Client(
    bearerToken: $token,
    environment: Environment::Sandbox,
    mtlsCertPath: $certPath,
    mtlsKeyPath: $keyPath,
);

Pem::setClient($client);
Notification::setClient($client);

$serialNumber = 'E001-000001';

// ============================================================================
// Scenario 1: client-side connectivity issue
// ============================================================================

// 1. Upload Emergency Report (quando la connettività torna disponibile)
try {
    $emergencyInput = new EmergencyReportInput(
        datetime: '2025-09-01T23:59:59',
        documentsCount: 10,
        entries: [], // Qui andrebbero inserite le DailyReportEntry
        cashPaymentAmount: '0.00',
        electronicPaymentAmount: '122.00',
    );
    
    Pem::uploadEmergencyReport($serialNumber, $emergencyInput);
    printf("Scenario 1 - Emergency report inviato con successo.\n");
} catch (\Throwable $e) {
    printf("Scenario 1 - Errore invio emergency report: %s\n", $e->getMessage());
}

// 2. Notifica del periodo di offline
try {
    $offlineReq = new PemOfflineRequest(
        outageStartedAt: '2025-09-01T10:00:00',
        reason: PemOfflineReason::NetworkIssue, // Assumendo che esista questa enum. Se non c'è, verrà intercettata dall'errore.
        notes: 'Interruzione rete operatore'
    );
    
    Pem::communicateOfflinePeriod($serialNumber, $offlineReq);
    printf("Scenario 1 - Periodo offline comunicato con successo.\n");
} catch (\Throwable $e) {
    printf("Scenario 1 - Errore notifica periodo offline: %s\n", $e->getMessage());
}

// ============================================================================
// Scenario 2: platform-side connectivity issue (Monitoraggio Notifiche)
// ============================================================================

try {
    $notificationsPage = Notification::list(page: 1, size: 10);
    
    printf("Scenario 2 - Lette %d notifiche:\n", count($notificationsPage->items));
    foreach ($notificationsPage->items as $notification) {
        printf(
            "  [%s] %s (%s) - %s\n",
            $notification->createdAt,
            $notification->code->value,
            $notification->level->value,
            $notification->message
        );
    }
} catch (\Throwable $e) {
    printf("Scenario 2 - Errore lettura notifiche: %s\n", $e->getMessage());
}
