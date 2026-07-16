<?php

declare(strict_types=1);

/**
 * Esempio completo: onboarding di un Supplier da zero fino all'emissione di uno scontrino.
 *
 * Ricalca il tutorial ufficiale "Getting Started as a Supplier":
 * 1. Login come Supplier
 * 2. Crea un merchant
 * 3. Crea un PEM per il merchant
 * 4. Login come Merchant
 * 5. Attiva il PEM
 * 6. Crea un cash register (ottiene il certificato mTLS + chiave privata)
 * 7. Scrive certificato/chiave su disco
 * 8. Crea un Client con mTLS (porta 443) ed emette uno scontrino
 * 9. Recupera lo scontrino e il suo dettaglio fiscale completo
 * 10. Annulla lo scontrino
 *
 * Nota importante: ApiResource::setClient() condivide un unico slot statico tra
 * TUTTE le resource (Merchant, Pem, CashRegister, Receipt, ReceiptDetails, ecc.).
 * Per questo motivo richiamiamo setClient() ogni volta che cambia il bearer token
 * (Supplier -> Merchant) o la configurazione mTLS (nessun mTLS fino al cash register,
 * poi mTLS (porta 443) solo per gli endpoint /mf1/receipts*).
 */

require __DIR__ . '/../vendor/autoload.php';

use AndreaBallarin\ACubeItalyReceipts\{AuthenticationService, ApiResource, Client, Environment};
use AndreaBallarin\ACubeItalyReceipts\Resources\{
    CashRegister,
    Merchant,
    MerchantDraft,
    PaymentDetail,
    Pem,
    Receipt,
    ReceiptDetails,
    ReceiptDraft,
    ReceiptItem,
};
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\PaymentType;
use AndreaBallarin\ACubeItalyReceipts\ValueObjects\Address;
use AndreaBallarin\ACubeItalyReceipts\Exceptions\AcubeException;

// ============================================================================
// Step 1: Login come Supplier
// ============================================================================

$supplierEmail = getenv('ACUBE_EMAIL') ?: throw new RuntimeException('ACUBE_EMAIL env var not set');
$supplierPassword = getenv('ACUBE_PASSWORD') ?: throw new RuntimeException('ACUBE_PASSWORD env var not set');

try {
    $auth = new AuthenticationService(environment: Environment::Sandbox);
    $supplierToken = $auth->login(email: $supplierEmail, password: $supplierPassword);
    printf("Supplier login OK, token: %s...\n", substr($supplierToken, 0, 20));

    // Client senza mTLS: usato per merchant/pem (endpoint su porta standard)
    $supplierClient = new Client(bearerToken: $supplierToken, environment: Environment::Sandbox);
    ApiResource::setClient($supplierClient);

    // ========================================================================
    // Step 2: Crea un nuovo merchant
    // ========================================================================

    $merchantEmail = 'merchant+' . time() . '@example.com';
    $merchantPassword = 'MerchantP4$$w0rd';

    $merchantDraft = new MerchantDraft(
        vatNumber: '12345678901',
        address: new Address(
            streetAddress: 'street name',
            streetNumber: 'xx',
            zipCode: '00000',
            city: 'City',
            province: 'XX',
        ),
        businessName: 'business name',
        email: $merchantEmail,
        password: $merchantPassword,
    );

    $merchant = Merchant::create($merchantDraft);
    printf("Merchant creato: uuid=%s\n", $merchant->uuid);

    // ========================================================================
    // Step 3: Crea un PEM per il merchant
    // ========================================================================

    $pem = Pem::create($merchant->uuid);
    printf("PEM creato: serial=%s\n", $pem->serialNumber);

    // ========================================================================
    // Step 4: Login come Merchant
    // ========================================================================

    $merchantToken = $auth->login(email: $merchantEmail, password: $merchantPassword);
    printf("Merchant login OK, token: %s...\n", substr($merchantToken, 0, 20));

    // Client senza mTLS, ma con il bearer token del Merchant
    $merchantClient = new Client(bearerToken: $merchantToken, environment: Environment::Sandbox);
    ApiResource::setClient($merchantClient);

    // ========================================================================
    // Step 5: Attiva il PEM
    // ========================================================================

    Pem::activate($pem->serialNumber, (string) $pem->registrationKey);
    printf("PEM attivato: serial=%s\n", $pem->serialNumber);

    // ========================================================================
    // Step 6: Crea un cash register (ottiene certificato mTLS + chiave privata)
    // ========================================================================

    $cashRegister = CashRegister::create($pem->serialNumber, 'Cash register first floor');
    printf("Cash register creato: uuid=%s\n", $cashRegister->uuid);

    // ========================================================================
    // Step 7: Scrive certificato e chiave su disco (già con newline reali)
    // ========================================================================

    $certsDir = __DIR__ . '/../certs';
    if (!is_dir($certsDir)) {
        mkdir($certsDir, 0700, recursive: true);
    }

    $certPath = $certsDir . '/device.pem';
    $keyPath = $certsDir . '/device.key';
    file_put_contents($certPath, $cashRegister->mtlsCertificate);
    file_put_contents($keyPath, $cashRegister->privateKey);
    chmod($certPath, 0600);
    chmod($keyPath, 0600);
    printf("Certificato salvato in: %s\n", $certPath);

    // ========================================================================
    // Step 8: Client con mTLS (porta 443) ed emissione scontrino
    // ========================================================================

    $receiptsClient = new Client(
        bearerToken: $merchantToken,
        environment: Environment::Sandbox,
        mtlsCertPath: $certPath,
        mtlsKeyPath: $keyPath,
    );
    ApiResource::setClient($receiptsClient);

    $item = new ReceiptItem(
        quantity: '1.00',
        description: 'Test item',
        unitPrice: '100',
        vatRateCode: '22',
    );

    $draft = new ReceiptDraft(
        items: [$item],
        paymentDetails: [
            new PaymentDetail(type: PaymentType::Electronic, amount: '100.00'),
        ],
    );

    $receipt = Receipt::create($draft);
    printf("Scontrino creato: uuid=%s, documento=%s\n", $receipt->uuid, $receipt->documentNumber);

    // ========================================================================
    // Step 9: Recupera lo scontrino e il dettaglio fiscale completo
    // ========================================================================

    $fetched = Receipt::get($receipt->uuid);
    printf("Scontrino recuperato: status=%s\n", $fetched->status->value);

    $details = ReceiptDetails::get($receipt->uuid);
    printf(
        "Dettaglio fiscale: imponibile=%s, iva=%s, righe=%d\n",
        $details->totalTaxableAmount,
        $details->totalVatAmount,
        count($details->items),
    );

    // ========================================================================
    // Step 10: Annulla lo scontrino
    // ========================================================================

    $voided = $fetched->void('Test cancellation');
    printf("Scontrino annullato: void_uuid=%s\n", $voided->uuid);
} catch (AcubeException $e) {
    fwrite(STDERR, sprintf(
        "Acube error [%d] %s: %s\n",
        $e->problem->status,
        $e->problem->title,
        $e->problem->detail,
    ));
    exit(1);
} catch (\Throwable $e) {
    fwrite(STDERR, "Error: {$e->getMessage()}\n");
    exit(1);
}

echo "\nOnboarding completo, tutti gli step sono andati a buon fine!\n";
