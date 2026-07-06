<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts;

/**
 * Classe base per le risorse API (es. Receipt, ReceiptDraft).
 * Fornisce due modi di accedere al Client:
 *
 * 1. **Modalità statica (Service Locator):**
 *    Chiama setClient() una sola volta, poi le risorse lo usano tramite client()
 *    ```php
 *    Receipt::setClient($client);
 *    $receipt = Receipt::create($draft);
 *    ```
 *
 * 2. **Modalità instance-based (Dependency Injection):**
 *    Il client viene iniettato al costruttore, disponibile tramite $this->client
 *    ```php
 *    $receipt = Receipt::createFromClient($draft, $client);
 *    // oppure subclass che accetta client nel costruttore
 *    ```
 *
 * La modalità statica è comoda per test semplici e script, mentre instance-based
 * è preferibile per applicazioni con container DI (Symfony, Laravel, ecc.).
 */
abstract readonly class ApiResource extends Model
{
    /** Client condiviso a livello di processo (modalità statica) */
    private static ?Client $sharedClient = null;

    /**
     * Registra il Client statico condiviso da tutte le resource (modalità service locator).
     * Chiama questo una sola volta all'inizio dell'applicazione, prima di usare i metodi statici.
     *
     * @param Client $client il client da registrare
     */
    public static function setClient(Client $client): void
    {
        self::$sharedClient = $client;
    }

    /**
     * Ritorna il Client statico condiviso.
     * Solleva LogicException se setClient() non è stato chiamato.
     *
     * @throws \LogicException se il client non è stato registrato
     *
     * @return Client
     */
    protected static function client(): Client
    {
        if (self::$sharedClient === null) {
            throw new \LogicException(
                static::class . '::setClient() must be called before using static resource methods.',
            );
        }

        return self::$sharedClient;
    }

    /**
     * Ritorna il Client statico senza sollevare eccezione (ritorna null se non disponibile).
     * Utile per verificare se il client è stato registrato senza sollevare.
     *
     * @return ?Client
     *
     * @internal
     */
    protected static function clientOrNull(): ?Client
    {
        return self::$sharedClient;
    }
}
