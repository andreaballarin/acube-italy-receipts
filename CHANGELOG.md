# Changelog

All notable changes to this project will be documented in this file.

## 1.0.10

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
