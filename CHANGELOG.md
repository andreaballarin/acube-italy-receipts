# Changelog

All notable changes to this project will be documented in this file.

## 2.0.0 - 2026-12-01

Adeguamento alla release A-Cube eReceipts Dicembre 2026 (MF1 & MF2).

### Breaking Changes

- **Pagamenti con buoni (`PaymentType` / `PaymentDetail`)**:
  - Rimosso `PaymentType::Ticket` (`ticket`) e sostituito con `PaymentType::MealVouchers` (`meal_vouchers`) e `PaymentType::OtherVouchers` (`other_vouchers`).
  - Rinominato `PaymentType::Credit` (`credit`) in `PaymentType::UncollectedGoods` (`uncollected_goods`).
  - Rinominato `PaymentDetail::$ticketQuantity` (`ticket_quantity`) in `PaymentDetail::$voucherCount` (`voucher_count`), con validazione obbligatoria (`>= 1`) per `meal_vouchers`/`other_vouchers` e `null` per tutte le altre tipologie.
- **Resi (`return-data`)**:
  - Sostituito l'endpoint rimosso `GET /v1/mf1/receipts/{receipt_uuid}/returnable-items` con `GET /v1/mf1/receipts/{receipt_uuid}/return-data` tramite `Receipt::returnData()` (ritorna `ReturnDataOutput` con `items`, `lottery`, `summary` e `paymentDetails`). `Receipt::returnableItems()` è ora deprecato e delega internamente a `Receipt::returnData()->items`.
  - Aggiunti `surcharge` e `atecoCode` su `ReturnableReceiptItem`.
- **Logo e configurazione PEM (`PemConfigurationInput`)**:
  - Rimosso `logo` da `PemConfigurationInput` (`POST /v1/mf2/pems` e `PUT /v1/mf2/pems/{serial_number}/configuration`).
  - Aggiunti `Pem::uploadConfigurationLogo()` (`PUT .../configuration/logo`, `Content-Type: image/png`, 204) e `Pem::deleteConfigurationLogo()` (`DELETE .../configuration/logo`, 204).
- **Periodi di inattività (`POST /v1/mf1/pems/{serial_number}/inactivity-period`)**:
  - Confermata e testata la gestione di `202 Accepted` con body vuoto e degli errori di validazione `422` (`AcubeValidationException`).
- **Dismissione PEM (`POST /v1/mf2/pems/{serial_number}/discard`)**:
  - Aggiunti `Pem::discard()` (gestisce `202` senza leggere/deserializzare il body) e l'enum `PemDiscardReason` (incluso il nuovo valore `pem-inactivity`).

### Added

- **Ripartizione pagamenti nei resi**: supporto al campo opzionale `paymentDetails` (`ReturnPaymentDetail[]` + enum `ReturnPaymentType`) su `ReturnViaSamePemInput`.
- **Opzione buoni pasto fatturati all'emittente**: aggiunto `mealVouchersInvoicedToIssuer` (e `displayCashRegisterName`) su `PemConfigurationInput`/`PemConfigurationOutput`, e `MealVouchersInvoicedToIssuer` su `PemDetailedOutput`.
- **Password PKCS#12**: aggiunto `CashRegister::$pkcs12Password` (`mtls_certificate.pkcs12_password`).
- **Emergency Report MF2**: aggiunti `status` (`Mf2ReportStatus`) e `completedAt` su `EmergencyReportOutput`, oltre a `Pem::downloadEmergencyReport()` e `Pem::downloadEmergencyReportResult()`.
- **Nuovi endpoint MF1 e MF2**:
  - `DeviceEvent` e `DeviceEventTransmission` (MF1 e MF2, inclusi `/download` e `/result` XML)
  - `InactivityPeriod` (MF1 e MF2)
  - `BackofficeReport` (MF1: list, requests, PDF, `diagnostics`, `journal-reading`, `maintenance-operations`, `receipts`)
  - `Swid` (MF1: verifica stato SWID e download XML per componente)
- **Specifiche OpenAPI split**: aggiunti `docs/gov-it-ereceipts-mf1-api.json` e `docs/gov-it-ereceipts-mf2-api.json`.

### Changed

- Aggiornato `ReceiptItem` con `atecoCode` opzionale (6 caratteri), `Pem::create()` con `onPremise`, `PemBasicOutput` con `configurationSynchronised`, `VatRateEnum` (`4.00`, `5.00`, `10.00`, `22.00`), e docblock `itemsPerPage` (fino a 100) su `Merchant::list()`, `Pem::listForMerchant()`, `Pem::listEmergencyReports()`.
- Esteso `Client::requestRaw()` per supportare upload binari con `Content-Type` personalizzato.

## 1.0.11

### Added

- **PaymentDetail Model**: Introdotto il modello `PaymentDetail` per gestire i dettagli di pagamento nei documenti commerciali (Receipts).
- **PaymentType Enum**: Aggiunto l'enum `PaymentType` per definire e validare le tipologie di pagamento (es. contanti, pagamenti elettronici, ticket restaurant, sconti, ecc.).
- **Endpoint per i Resi**: Implementati in `Receipt` nuovi metodi e costanti per gestire diverse tipologie di reso e annullamento degli scontrini:
  - Reso standard (`return`)
  - Reso tramite dispositivo differente (`return-via-different-device`)
  - Reso con prova (`return-with-proof`)
- **Filtri PEM**: Aggiunta la possibilità di ottenere la lista delle ricevute per specifico PEM.
- **OpenAPI Spec**: Integrata la specifica OpenAPI v1 per le eReceipts nel file `docs/gov-it-ereceipts-api-v1.json`.

### Changed

- **Struttura dei Pagamenti (Breaking Change)**: In `ReceiptDraft`, rimossi i campi statici per gli importi (`cashPaymentAmount`, `electronicPaymentAmount`, `ticketRestaurantPaymentAmount`, `ticketRestaurantQuantity`, `servicesUncollectedAmount`, `goodsUncollectedAmount`, `discount`). Ora è obbligatorio passare un array di oggetti `PaymentDetail` tramite la property `$paymentDetails`. Questo rende la gestione dei pagamenti molto più flessibile e in linea con le nuove API.
- **Versione API Endpoints**: Tutti gli endpoint delle API per `ReceiptDetails`, `Notification`, `CashRegister`, `Merchant`, `Pem`, e `Receipt` sono stati aggiornati con il path corretto per la versione `v1` (es. `/v1/mf1/...`).

### Fixed

- **Correzione Typo DCR**: In `ReceiptDraft`, la proprietà errata `uncollectedDcnToSsn` è stata rinominata in `uncollectedDcrToSsn` (Distinta Contabile Riepilogativa SSN).
- **Bugfix Sintassi PHP**: Sistemato un errore di sintassi (mancanza di `return [`) nel metodo `toArray()` di `ReceiptDraft`.
