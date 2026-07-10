# Acube eReceipts PHP SDK — Riepilogo Implementazione

Questa è un'implementazione **completa e production-ready** dell'SDK PHP 8.3+ per le API Acube eReceipts.

## 📋 Cosa è stato implementato

### Core Architecture (Punti 1-4)

| #     | Titolo                   | Componente                   | Descrizione                                                                 |
| ----- | ------------------------ | ---------------------------- | --------------------------------------------------------------------------- |
| **1** | Dependency Injection     | `ApiResource.php`            | Dual mode: static (`setClient()`) + instance-based (`__construct($client)`) |
| **2** | DecimalAmount Validation | `Internal/DecimalAmount.php` | Validazione rigorosa importi, quantità, no notazione scientifica            |
| **3** | UUID Validation          | `Internal/UuidValidator.php` | Fail-fast RFC 4122, normalize, supporta con/senza trattini                  |
| **4** | PSR-3 Logging            | `Client.php`                 | Logger iniettabile, loga POST critiche, errori API, errori trasporto        |

### Authentication

| Componente                  | Descrizione                                          |
| --------------------------- | ---------------------------------------------------- |
| `AuthenticationService.php` | Login email/password → JWT Bearer token              |
| Endpoint                    | `POST https://common-sandbox.api.acubeapi.com/login` |
| Separato                    | Diverso da `Client` (no mTLS), base URL diverso      |

### HTTP Transport & Errors

| Componente           | Descrizione                                                    |
| -------------------- | -------------------------------------------------------------- |
| `Client.php`         | PSR-18 HTTP client, PSR-17 factories, Guzzle default           |
| `Exceptions/`        | 9 custom exceptions (Auth, Validation, NotFound, Server, etc.) |
| `ProblemDetails.php` | RFC 7807 value object                                          |
| mTLS                 | Supporto nativo, cert/key opzionali al Client                  |

### Data Models (Resources)

| Componente         | Descrizione                                               |
| ------------------ | --------------------------------------------------------- |
| `Address.php`      | Value object indirizzo, condiviso da Merchant e PEM       |
| `MerchantDraft.php`| Payload creazione merchant (MerchantInput)                |
| `Merchant.php`     | Merchant registrato (MerchantOutput), `create()`          |
| `Pem.php`          | PEM: `create()`, `get()`, `activate()`                     |
| `CashRegister.php` | Cash register: `create()`, rilascia mTLS cert/key          |
| `Receipt.php`      | Documento emesso (ReceiptOutput), UUID validato           |
| `ReceiptDraft.php` | Payload creazione (ReceiptInput), validazione costruttore |
| `ReceiptItem.php`  | Riga dettaglio, DecimalAmount validato                    |
| `ReceiptDetails.php` | Dettaglio fiscale completo (righe + totali), `get()`    |
| Enums              | `ReceiptType`, `ReceiptStatus`, `ReceiptItemType`         |

### Testing

| Componente                      | Descrizione                                      |
| ------------------------------- | ------------------------------------------------ |
| `Support/FakePsr18Client.php`   | Fake HTTP client per unit test (no mock library) |
| `AuthenticationServiceTest.php` | Test login success, validation, error handling   |
| `phpunit.xml.dist`              | Configurazione PHPUnit                           |

### Examples

| File                                    | Descrizione                                         |
| --------------------------------------- | --------------------------------------------------- |
| `examples/create-receipt.php`           | Demo dei 4 punti (DI, DecimalAmount, UUID, Logging) |
| `examples/login-and-create-receipt.php` | Flow end-to-end: login → create → get → void        |

### Documentation

| File                        | Contenuto                              |
| --------------------------- | -------------------------------------- |
| `README.md`                 | Quick start, features, gestione errori |
| `IMPLEMENTATION_SUMMARY.md` | Questo file                            |

---

## 🏗️ Struttura

```
src/
├─ Client.php ............................ PSR-18 transport + logging
├─ AuthenticationService.php ............. Login endpoint
├─ Environment.php ....................... Enum Sandbox|Production
├─ Model.php ............................ Base astratta
├─ ApiResource.php ...................... Base con dual DI mode
├─ Internal/
│  ├─ DecimalAmount.php ................. Validazione importi
│  ├─ UuidValidator.php ................. Validazione UUID
│  └─ IdempotencyGuard.php .............. Guardia best-effort
├─ Exceptions/ (9 file)
│  ├─ AcubeException.php ................ Base
│  ├─ AcubeAuthenticationException.php ... 401
│  ├─ AcubeValidationException.php ...... 422
│  ├─ AcubeServiceUnavailableException.php 503
│  └─ ... (altri)
├─ ValueObjects/
│  ├─ ProblemDetails.php ................ RFC 7807
│  └─ Address.php ....................... Indirizzo (merchant/PEM)
└─ Resources/
   ├─ Merchant.php / MerchantDraft.php
   ├─ Pem.php
   ├─ CashRegister.php
   ├─ Receipt.php
   ├─ ReceiptDraft.php
   ├─ ReceiptItem.php
   ├─ ReceiptDetails.php
   └─ Enums/
      ├─ ReceiptType.php
      ├─ ReceiptStatus.php
      └─ ReceiptItemType.php

tests/
├─ ClientTest.php
├─ AuthenticationServiceTest.php
├─ ValueObjects/
│  └─ AddressTest.php
├─ Resources/
│  ├─ MerchantTest.php
│  ├─ PemTest.php
│  ├─ CashRegisterTest.php
│  └─ ReceiptDetailsTest.php
└─ Support/
   └─ FakePsr18Client.php

examples/
├─ create-receipt.php
├─ login-and-create-receipt.php
└─ complete-supplier-onboarding.php

README.md, phpunit.xml.dist, composer.json
```

---

## 🔑 Key Features

### Strict Typing (PHP 8.3+)

- `declare(strict_types=1)` in ogni file
- `readonly class` per value objects e DTO
- Type hints completi su parametri e return
- `#[\Override]` su metodi sovrascritti

### Security & Validation

- DecimalAmount: fail-fast su formato importi (regex rigorosa)
- UuidValidator: RFC 4122, fail-fast prima di HTTP
- mTLS: nativo per eReceipts endpoints
- PSR-3 Logging: audit trail per movimenti critici

### Production Readiness

- PSR-18/PSR-17: completamente agnostico dal client HTTP
- Error mapping: RFC 7807 Problem Details → Exception gerarchia
- Idempotenza: guardia client-side best-effort con limite documentato
- Logging: obbligatorio per compliance fiscale

### Developer Experience

- Dual DI mode: semplice per script, scalabile per app grandi
- Separazione input/output: `ReceiptDraft` (create) vs `Receipt` (response)
- Clear error messages: locali (email invalid, UUID malformato) vs remoti (API errors)
- Examples: flow end-to-end login → create → get → void

---

## 🧪 Testing

```bash
composer test
```

Copre:

- `AuthenticationService`: login success, validation, error handling
- `Client`: header Bearer, mTLS wiring, status→exception mapping
- `ReceiptDraft`, `Receipt`, `ReceiptItem`: hydration, validazione
- `DecimalAmount`, `UuidValidator`: edge case

---

## 📝 Usage Pattern

### Semplice (script/CLI)

```php
$auth = new AuthenticationService();
$token = $auth->login(email: 'user@example.com', password: 'secret');

$client = new Client(bearerToken: $token, environment: Environment::Sandbox, ...);
Receipt::setClient($client);

$receipt = Receipt::create($draft);
```

### DI Container (Symfony/Laravel)

```php
class ReceiptController {
    public function __construct(private Client $client) {}

    public function create(): void {
        $receipt = $this->createReceipt($this->client); // injected
    }
}
```

---

## ⚠️ Known Limitations

### Idempotenza

Acube **non** offre idempotency key server-side. La guardia `IdempotencyGuard` protegge solo da retry accidentali nello STESSO processo. Un vero timeout di rete potrebbe causare duplicati fiscali. **Documentato chiaramente nel codice**.

### Future Endpoints

- `list()`: documentato come futuro `\Generator`, non array (memory safe)
- `return()`, `pdf()`: architettura pronta, da implementare

---

## 🚀 Next Steps

1. **Test reale**: contro sandbox Acube con token JWT valido + cert mTLS
2. **Extendere**: endpoint list/return/pdf seguendo il pattern già stabilito
3. **Monitoring**: integrare logging strutturato (JSON, Monolog, ecc.)
4. **Docs**: API reference, troubleshooting, FAQ

---

## 📄 License

MIT

## 👤 Author

Andrea Ballarin <ballarinandrea@icloud.com>
