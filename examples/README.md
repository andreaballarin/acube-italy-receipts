# Acube eReceipts SDK — Examples

## 📌 File di esempio disponibili

### 1. `test-login.php` (nella root)
Test semplice del login Acube con validazione locale.

**Utilizzo:**
```bash
ACUBE_EMAIL=user@example.com ACUBE_PASSWORD=secret php test-login.php
```

**Cosa fa:**
- ✅ Test validation locale (email vuota, email malformata, password vuota)
- ✅ Login reale contro Acube Sandbox
- ✅ Salva il token in `.token` per utilizzi futuri
- ✅ Mostra i prossimi step

**Output esempio:**
```
═════════════════════════════════════════════════════════════
  Acube eReceipts SDK — Login Test
═════════════════════════════════════════════════════════════

📋 Test 1: Validation — email vuota
  ✅ PASS: email must be a valid email address

📋 Test 2: Validation — password vuota
  ✅ PASS: password cannot be empty

...

✅ Login successful!
📊 Token Details:
  Length: 456 characters
  Prefix: eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...
  Type: JWT Bearer

💾 Token salvato in: .token
```

---

### 2. `create-receipt.php`
Crea uno scontrino con token già disponibile (da env var `ACUBE_TOKEN`).

**Prerequisiti:**
- Token JWT disponibile in env var `ACUBE_TOKEN`
- Certificati mTLS (`certs/device.pem` + `certs/device.key`)

**Utilizzo:**
```bash
# Opzione 1: Da env var
export ACUBE_TOKEN="eyJhbGc..."
export ACUBE_CERT_PATH="/path/to/cert.pem"
export ACUBE_KEY_PATH="/path/to/key.pem"
php examples/create-receipt.php

# Opzione 2: Token da .token (generato da test-login.php)
export ACUBE_TOKEN=$(cat .token)
php examples/create-receipt.php
```

**Cosa fa:**
- ✅ Validazione DecimalAmount sui campi di importo
- ✅ Validazione UUID su Receipt::get()
- ✅ Logging PSR-3 dei movimenti
- ✅ Crea, recupera e annulla uno scontrino

---

### 3. `login-and-create-receipt.php`
Flow end-to-end: login → create → get → void.

**Prerequisiti:**
- Credenziali email + password (env var `ACUBE_EMAIL` + `ACUBE_PASSWORD`)
- Certificati mTLS (`certs/device.pem` + `certs/device.key`)

**Utilizzo:**
```bash
export ACUBE_EMAIL="user@example.com"
export ACUBE_PASSWORD="secret"
export ACUBE_CERT_PATH="/path/to/cert.pem"
export ACUBE_KEY_PATH="/path/to/key.pem"
php examples/login-and-create-receipt.php
```

**Cosa fa:**
- ✅ Login automatico (ottiene JWT)
- ✅ Crea uno scontrino con il token
- ✅ Recupera lo scontrino per UUID
- ✅ Annulla lo scontrino

**Output esempio:**
```
Login successful, token: eyJhbGciOiJIUzI1NiI...
Receipt created: UUID=550e8400-e29b-41d4-a716-446655440000, Document=0001-0001
Receipt fetched: status=ready
Receipt voided: void_uuid=550e8401-e29b-41d4-a716-446655440001

All steps completed successfully!
```

---

### 4. `complete-supplier-onboarding.php`
Flow di onboarding completo: supplier login → merchant → PEM → attivazione → cash register → scontrino.

**Prerequisiti:**
- Credenziali Supplier (env var `ACUBE_EMAIL` + `ACUBE_PASSWORD`)

**Utilizzo:**
```bash
export ACUBE_EMAIL="supplier@example.com"
export ACUBE_PASSWORD="secret"
php examples/complete-supplier-onboarding.php
```

**Cosa fa:**
- ✅ Login come Supplier
- ✅ Crea un merchant (`Merchant::create()`)
- ✅ Crea un PEM (`Pem::create()`)
- ✅ Login come Merchant
- ✅ Attiva il PEM (`Pem::activate()`)
- ✅ Crea un cash register e salva certificato mTLS + chiave privata su disco (`CashRegister::create()`)
- ✅ Emette, recupera (summary + dettaglio fiscale) e annulla uno scontrino

Usa questo esempio come punto di partenza se non hai ancora un merchant/PEM/cash register attivi.

---

## 🔧 Setup rapido

### Step 1: Clone e installa dipendenze
```bash
cd acube-italy-receipts
composer install
```

### Step 2: Copia .env.example in .env e configura
```bash
cp .env.example .env
# Modifica .env con le tue credenziali Acube
```

### Step 3: Test del login
```bash
php test-login.php
```

### Step 4: Se il login funziona
```php
# Il token è salvato in .token
export ACUBE_TOKEN=$(cat .token)

# Adesso puoi creare uno scontrino
php examples/create-receipt.php
```

---

## 📝 Note

### Certificati mTLS
I certificati mTLS sono richiesti solo per gli endpoint eReceipts (`POST /mf1/receipts`, ecc.).

Non servono per:
- Login (AuthenticationService)
- Validazione locale

### Token JWT
Il token JWT:
- Scade dopo ~1 ora (refresh-token non incluso in questo SDK)
- È salvato in `.token` da `test-login.php` (aggiungilo a `.gitignore`)
- Può essere usato per più richieste HTTP

### Logging
Tutti gli example usano un semplice logger che stampa a stderr.

Per logging strutturato (JSON, Monolog, ecc.), inietta un `Psr\Log\LoggerInterface` nel Client:
```php
$client = new Client(
    bearerToken: $token,
    logger: new MyStructuredLogger(),
);
```

---

## 🐛 Troubleshooting

### "ACUBE_TOKEN env var not set"
```bash
export ACUBE_TOKEN="your-jwt-token"
# oppure
php test-login.php  # per generare un token nuovo
```

### "Login failed: Invalid email or password"
- Verifica che le credenziali siano corrette
- Assicurati che l'email sia registrata in Acube Sandbox
- Prova il login da un browser o via curl per verificare

### "Certificate verification failed"
- Verifica che i percorsi ai certificati siano corretti
- Assicurati che i certificati siano nel formato PEM
- Se la chiave è protetta da password, usa `ACUBE_KEY_PASSPHRASE`

### "UUID validation failed"
- Controlla che il UUID sia in formato RFC 4122
- Supportati entrambi i formati: `550e8400-e29b-41d4-a716-446655440000` e `550e8400e29b41d4a716446655440000`

---

## 📚 Altro

Per una guida completa all'SDK, vedi [README.md](../README.md) nella root.
