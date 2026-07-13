<?php

declare(strict_types=1);

/**
 * Esempio di annullamento di uno scontrino (Void Receipt) tramite l'SDK Acube eReceipts.
 * 
 * Riflette i casi descritti in docs/docs-acubeapi-com-documentation-italy-ereceipts-void-receipt.md
 */

require __DIR__ . '/../vendor/autoload.php';

use AndreaBallarin\ACubeItalyReceipts\Client;
use AndreaBallarin\ACubeItalyReceipts\Environment;
use AndreaBallarin\ACubeItalyReceipts\Resources\Receipt;
use AndreaBallarin\ACubeItalyReceipts\Resources\VoidViaDifferentDeviceInput;
use AndreaBallarin\ACubeItalyReceipts\Resources\VoidWithProofInput;
use AndreaBallarin\ACubeItalyReceipts\Resources\ReceiptItem;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\ReceiptItemType;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\ReceiptProofType;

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
Receipt::setClient($client);

// Helper item per gli esempi (corrisponde al prodotto dello scontrino da annullare)
$productItem = new ReceiptItem(
    quantity: '1.00',
    description: 'Product',
    unitPrice: '122.00',
    type: ReceiptItemType::Goods,
    vatRateCode: '22.00',
);

// ============================================================================
// Case 1: Void a sale receipt issued by the same PEM
// ============================================================================
try {
    // Si annulla tramite il numero del documento ("document_number")
    $receipt = Receipt::voidByDocumentNumber('0001-0001');
    printf("Case 1 - Scontrino annullato: UUID=%s, type=%s\n", $receipt->uuid, $receipt->type->value);
} catch (\Throwable $e) {
    printf("Case 1 - Errore: %s\n", $e->getMessage());
}

// ============================================================================
// Case 2: Void a sale receipt issued by a different device
// ============================================================================
try {
    $inputDevice = new VoidViaDifferentDeviceInput(
        deviceId: 'E001-000001',            // ID del dispositivo originale
        documentNumber: '0001-0001',        // Numero scontrino originale
        documentDatetime: '2025-09-01T10:00:00',
        items: [$productItem]               // Righe da annullare
    );
    
    $receiptDevice = Receipt::voidViaDifferentDevice($inputDevice);
    printf("Case 2 - Scontrino annullato (altro dispositivo): UUID=%s\n", $receiptDevice->uuid);
} catch (\Throwable $e) {
    printf("Case 2 - Errore: %s\n", $e->getMessage());
}

// ============================================================================
// Case 3: Void a sale receipt identified by other supporting evidence
// ============================================================================
try {
    $inputProof = new VoidWithProofInput(
        items: [$productItem],
        proof: ReceiptProofType::POS,       // Prova d'acquisto (es. ricevuta POS)
        documentDatetime: '2025-09-01T10:00:00'
    );
    
    $receiptProof = Receipt::voidWithProof($inputProof);
    printf("Case 3 - Scontrino annullato (con prova): UUID=%s\n", $receiptProof->uuid);
} catch (\Throwable $e) {
    printf("Case 3 - Errore: %s\n", $e->getMessage());
}
