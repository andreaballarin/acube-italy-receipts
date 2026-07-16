<?php

declare(strict_types=1);

/**
 * Esempio di creazione di uno scontrino tramite l'SDK Acube eReceipts.
 *
 * Dimostra:
 * - Punto 1: Utilizzo del Client con DI (Dependency Injection)
 * - Punto 2: Validazione DecimalAmount dei campi di importo
 * - Punto 3: Validazione UUID sui metodi Receipt::get()
 * - Punto 4: Logging PSR-3 dei movimenti critici
 *
 * Prerequisiti:
 * - Token JWT valido in env var ACUBE_TOKEN
 * - Certificato mTLS (PEM + chiave) da un cash register attivato in Acube
 */

require __DIR__ . '/../vendor/autoload.php';

use AndreaBallarin\ACubeItalyReceipts\Client;
use AndreaBallarin\ACubeItalyReceipts\Environment;
use AndreaBallarin\ACubeItalyReceipts\Resources\Receipt;
use AndreaBallarin\ACubeItalyReceipts\Resources\ReceiptDraft;
use AndreaBallarin\ACubeItalyReceipts\Resources\ReceiptItem;
use AndreaBallarin\ACubeItalyReceipts\Resources\PaymentDetail;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\PaymentType;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\ReceiptItemType;
use AndreaBallarin\ACubeItalyReceipts\Exceptions\{
    AcubeValidationException,
    AcubeDuplicateRequestException,
    AcubeException,
};
use Psr\Log\LogLevel;

// ============================================================================
// Setup
// ============================================================================

// Legge il token dalla env var
$token = getenv('ACUBE_TOKEN') ?: throw new RuntimeException('ACUBE_TOKEN env var not set');

// Paths ai certificati mTLS (esempio)
$certPath = __DIR__ . '/../certs/device.pem';
$keyPath = __DIR__ . '/../certs/device.key';
$keyPassphrase = getenv('ACUBE_KEY_PASSPHRASE') ?: null;

// Crea un logger semplice (PSR-3) che stampa a stderr — nota il punto 4
$logger = new SimpleLogger();

// Costruisce il Client — nota il supporto per logging PSR-3
$client = new Client(
    bearerToken: $token,
    environment: Environment::Sandbox,
    mtlsCertPath: $certPath,
    mtlsKeyPath: $keyPath,
    mtlsKeyPassphrase: $keyPassphrase,
    logger: $logger,
);

// Registra il Client statico (modalità service locator, semplice per script)
Receipt::setClient($client);

// ============================================================================
// Esempio 1: Creazione di uno scontrino con validazione DecimalAmount (punto 2)
// ============================================================================

try {
    // Crea le righe — DecimalAmount valida automaticamente i decimali
    $espresso = new ReceiptItem(
        quantity: '1.00',      // esattamente 2 decimali, validato
        description: 'Espresso',
        unitPrice: '1.20',     // 2-8 decimali, validato
        type: ReceiptItemType::Goods,
        vatRateCode: '10.00',  // aliquota IVA standard italiano
    );

    $cornetto = new ReceiptItem(
        quantity: '1.00',
        description: 'Cornetto al cioccolato',
        unitPrice: '1.50',
        vatRateCode: '4.00',   // aliquota ridotta per alimenti
    );

    // Crea la draft con payment_details (API v1: i vecchi campi flat sono stati rimossi)
    $draft = new ReceiptDraft(
        items: [$espresso, $cornetto],
        paymentDetails: [
            new PaymentDetail(type: PaymentType::Cash, amount: '2.70'),
        ],
    );

    // Emette lo scontrino presso Acube
    // Il Client logga la richiesta POST (punto 4)
    $receipt = Receipt::create(
        draft: $draft,
        idempotencyKey: 'unique-key-' . time(), // guardia best-effort contro retry (punto 1)
    );

    printf(
        "Scontrino creato: UUID=%s, Documento=%s, Importo=%s\n",
        $receipt->uuid,
        $receipt->documentNumber,
        $receipt->totalAmount ?? 'N/A',
    );

    // ========================================================================
    // Esempio 2: Recupero di uno scontrino con validazione UUID (punto 3)
    // ========================================================================

    $fetched = Receipt::get($receipt->uuid);
    printf("Scontrino recuperato: status=%s\n", $fetched->status->value);

    // Se passassimo un UUID malformato, solleva InvalidArgumentException localmente
    // (non una chiamata HTTP inutile):
    try {
        Receipt::get('not-a-valid-uuid');
    } catch (\InvalidArgumentException $e) {
        printf("UUID validation works: %s\n", $e->getMessage());
    }

    // ========================================================================
    // Esempio 3: Annullamento
    // ========================================================================

    $voided = $fetched->void('Customer changed order');
    printf("Scontrino annullato: type=%s, void_uuid=%s\n", $voided->type->value, $voided->uuid);
} catch (AcubeValidationException $e) {
    // Errore 422: validazione Acube fallita
    fwrite(STDERR, "Acube validation error:\n");
    foreach ($e->violations() as $field => $message) {
        fwrite(STDERR, "  {$field}: {$message}\n");
    }
} catch (AcubeDuplicateRequestException $e) {
    // Guardia di idempotenza client-side (punto 1)
    fwrite(STDERR, "Duplicate request detected (same idempotency key within window): {$e->getMessage()}\n");
} catch (AcubeException $e) {
    // Qualsiasi altro errore API (401, 403, 404, 500, 503, ecc.)
    fwrite(STDERR, sprintf(
        "Acube API error [%d] %s: %s\n",
        $e->problem->status,
        $e->problem->title,
        $e->problem->detail,
    ));
} catch (\Throwable $e) {
    // Errori locali (validazione DecimalAmount, UuidValidator, ecc.)
    fwrite(STDERR, "Errore locale: {$e->getMessage()}\n");
}

// ============================================================================
// Logger PSR-3 semplice per stampare i log (punto 4)
// ============================================================================

class SimpleLogger implements \Psr\Log\LoggerInterface
{
    /**
     * Stampa il log a stderr con timestamp e livello.
     */
    public function log(string $level, string|\Stringable $message, array $context = []): void
    {
        $timestamp = date('Y-m-d H:i:s');
        $contextStr = $context ? ' ' . json_encode($context) : '';
        fwrite(STDERR, "[$timestamp] [$level] $message$contextStr\n");
    }

    public function emergency(string|\Stringable $message, array $context = []): void
    {
        $this->log(LogLevel::EMERGENCY, $message, $context);
    }

    public function alert(string|\Stringable $message, array $context = []): void
    {
        $this->log(LogLevel::ALERT, $message, $context);
    }

    public function critical(string|\Stringable $message, array $context = []): void
    {
        $this->log(LogLevel::CRITICAL, $message, $context);
    }

    public function error(string|\Stringable $message, array $context = []): void
    {
        $this->log(LogLevel::ERROR, $message, $context);
    }

    public function warning(string|\Stringable $message, array $context = []): void
    {
        $this->log(LogLevel::WARNING, $message, $context);
    }

    public function notice(string|\Stringable $message, array $context = []): void
    {
        $this->log(LogLevel::NOTICE, $message, $context);
    }

    public function info(string|\Stringable $message, array $context = []): void
    {
        $this->log(LogLevel::INFO, $message, $context);
    }

    public function debug(string|\Stringable $message, array $context = []): void
    {
        $this->log(LogLevel::DEBUG, $message, $context);
    }
}
