<?php

declare(strict_types=1);

/**
 * Esempio: Login + Creazione di uno scontrino.
 *
 * Dimostra il flusso end-to-end:
 * 1. Autentica l'utente presso Acube (email + password) → ottiene JWT
 * 2. Crea un Client con il token JWT
 * 3. Emette uno scontrino
 * 4. Recupera e annulla lo scontrino
 *
 * **Nota**: questo esempio presuppone che merchant, PEM e cash register esistano
 * già (i certificati mTLS in certs/device.pem e certs/device.key sono già stati
 * emessi). Per il flusso di onboarding completo (creazione merchant → PEM →
 * attivazione → cash register → primo scontrino), vedi
 * `examples/complete-supplier-onboarding.php`.
 */

require __DIR__ . '/../vendor/autoload.php';

use AndreaBallarin\ACubeItalyReceipts\{
    AuthenticationService,
    Client,
    Environment,
};
use AndreaBallarin\ACubeItalyReceipts\Resources\{
    Receipt,
    ReceiptDraft,
    ReceiptItem,
};
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\ReceiptItemType;
use AndreaBallarin\ACubeItalyReceipts\Exceptions\AcubeException;

// ============================================================================
// Step 1: Login
// ============================================================================

$email = getenv('ACUBE_EMAIL') ?: throw new RuntimeException('ACUBE_EMAIL env var not set');
$password = getenv('ACUBE_PASSWORD') ?: throw new RuntimeException('ACUBE_PASSWORD env var not set');

try {
    $auth = new AuthenticationService(environment: Environment::Sandbox);
    $token = $auth->login(email: $email, password: $password);
    printf("Login successful, token: %s...\n", substr($token, 0, 20));
} catch (AcubeException $e) {
    fwrite(STDERR, "Login failed: {$e->getMessage()}\n");
    exit(1);
}

// ============================================================================
// Step 2: Setup Client con il token ottenuto
// ============================================================================

$certPath = __DIR__ . '/../certs/device.pem';
$keyPath = __DIR__ . '/../certs/device.key';

$client = new Client(
    bearerToken: $token,
    environment: Environment::Sandbox,
    mtlsCertPath: $certPath,
    mtlsKeyPath: $keyPath,
);

Receipt::setClient($client);

// ============================================================================
// Step 3: Crea uno scontrino
// ============================================================================

try {
    $item = new ReceiptItem(
        quantity: '2.00',
        description: 'Caffè Espresso',
        unitPrice: '1.20',
        type: ReceiptItemType::Goods,
        vatRateCode: '10.00',
    );

    $draft = new ReceiptDraft(
        items: [$item],
        cashPaymentAmount: '2.40',
    );

    $receipt = Receipt::create($draft);
    printf(
        "Receipt created: UUID=%s, Document=%s\n",
        $receipt->uuid,
        $receipt->documentNumber,
    );

    // ========================================================================
    // Step 4: Recupera e annulla
    // ========================================================================

    $fetched = Receipt::get($receipt->uuid);
    printf("Receipt fetched: status=%s\n", $fetched->status->value);

    $voided = $fetched->void('Test cancellation');
    printf("Receipt voided: void_uuid=%s\n", $voided->uuid);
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

echo "\nAll steps completed successfully!\n";
