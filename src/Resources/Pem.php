<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Resources;

use AndreaBallarin\ACubeItalyReceipts\ApiResource;
use AndreaBallarin\ACubeItalyReceipts\Internal\UuidValidator;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\PemDiscardReason;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\PEMStatus;
use AndreaBallarin\ACubeItalyReceipts\ValueObjects\Address;

/**
 * PEM (Punto di Emissione Memorizzato) associato a un merchant.
 *
 * `create()`, `summary()`, `listForMerchant()`, `configuration()`, `updateConfiguration()`,
 * `configurationLogo()`, `uploadConfigurationLogo()`, `deleteConfigurationLogo()`, `discard()`,
 * `listEmergencyReports()`, `getEmergencyReport()`, `createEmergencyReport()`,
 * `downloadEmergencyReport()` e `downloadEmergencyReportResult()` chiamano gli endpoint `/mf2/*`
 * con il Supplier JWT (senza mTLS, porta standard).
 * `get()`, `activate()`, `list()`, `close()`, `uploadEmergencyReport()` e `downloadData()`
 * chiamano invece gli endpoint `/mf1/*` con il Merchant JWT (senza mTLS, porta standard).
 * `communicateInactivityPeriod()` e `communicateOfflinePeriod()` richiedono
 * invece mTLS (client con `mtlsCertPath` configurato, porta 443).
 * L'indirizzo fisico del PEM è ereditato dal merchant e non viene restituito qui.
 */
final class Pem extends ApiResource
{
    private const string CREATE_PATH = '/v1/mf2/pems';
    private const string LIST_PATH = '/v1/mf1/pems';
    private const string GET_PATH_FORMAT = '/v1/mf1/pems/%s';
    private const string ACTIVATION_PATH_FORMAT = '/v1/mf1/pems/%s/activation';
    private const string TELEMETRY_PATH_FORMAT = '/v1/mf1/pems/telemetry';
    private const string CLOSE_PATH_FORMAT = '/v1/mf1/pems/%s/close';
    private const string INACTIVITY_PERIOD_PATH_FORMAT = '/v1/mf1/pems/%s/inactivity-period';
    private const string OFFLINE_PERIOD_PATH_FORMAT = '/v1/mf1/pems/%s/offline-period';
    private const string EMERGENCY_REPORT_PATH_FORMAT = '/v1/mf1/pems/%s/emergency-reports';
    private const string DOWNLOAD_DATA_PATH_FORMAT = '/v1/mf1/pems/%s/download-data';
    private const string MF2_GET_PATH_FORMAT = '/v1/mf2/pems/%s';
    private const string MF2_LIST_BY_MERCHANT_PATH_FORMAT = '/v1/mf2/merchants/%s/pems';
    private const string MF2_CONFIGURATION_PATH_FORMAT = '/v1/mf2/pems/%s/configuration';
    private const string MF2_CONFIGURATION_LOGO_PATH_FORMAT = '/v1/mf2/pems/%s/configuration/logo';
    private const string MF2_DISCARD_PATH_FORMAT = '/v1/mf2/pems/%s/discard';
    private const string MF2_EMERGENCY_REPORTS_PATH_FORMAT = '/v1/mf2/pems/%s/emergency-reports';
    private const string MF2_EMERGENCY_REPORT_PATH_FORMAT = '/v1/mf2/pems/%s/emergency-reports/%s';
    private const string MF2_EMERGENCY_REPORT_DOWNLOAD_PATH_FORMAT = '/v1/mf2/pems/%s/emergency-reports/%s/download';
    private const string MF2_EMERGENCY_REPORT_RESULT_PATH_FORMAT = '/v1/mf2/pems/%s/emergency-reports/%s/result';

    /**
     * @param string $serialNumber identificativo del PEM (es. "A2F4-000001")
     * @param ?string $registrationKey chiave di registrazione, presente solo alla creazione
     *
     * @throws \InvalidArgumentException se serialNumber è vuoto
     */
    public function __construct(
        public string $serialNumber,
        public ?string $registrationKey = null,
    ) {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }
    }

    /**
     * Idrata un Pem da un array (decodificato dalla risposta Acube).
     *
     * @param array<string, mixed> $data
     *
     * @return self
     */
    #[\Override]
    public static function fromArray(array $data): static
    {
        return new self(
            serialNumber: (string) $data['serial_number'],
            registrationKey: isset($data['registration_key']) ? (string) $data['registration_key'] : null,
        );
    }

    /**
     * Serializza il Pem in formato Acube.
     *
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(): array
    {
        return [
            'serial_number' => $this->serialNumber,
            'registration_key' => $this->registrationKey,
        ];
    }

    /**
     * Crea un nuovo PEM per il merchant indicato.
     * Per impostare il logo dello scontrino, usare Pem::uploadConfigurationLogo() dopo la creazione.
     *
     * @param string $merchantUuid UUID del merchant proprietario (RFC 4122)
     * @param ?Address $address indirizzo del PEM, se diverso da quello del merchant
     * @param ?PemConfigurationInput $configuration configurazione di stampa iniziale (i campi omessi usano i default)
     * @param ?bool $onPremise se il PEM è on-premise (default false lato server)
     *
     * @throws \InvalidArgumentException se merchantUuid è malformato
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return self il PEM appena creato (con serialNumber e registrationKey)
     */
    public static function create(
        string $merchantUuid,
        ?Address $address = null,
        ?PemConfigurationInput $configuration = null,
        ?bool $onPremise = null,
    ): self {
        UuidValidator::assertValid($merchantUuid, 'merchant_uuid');

        $body = ['merchant_uuid' => $merchantUuid];
        if ($address !== null) {
            $body['address'] = $address->toArray();
        }
        if ($onPremise !== null) {
            $body['on_premise'] = $onPremise;
        }
        if ($configuration !== null) {
            $body['configuration'] = $configuration->toArray();
        }

        $response = self::client()->request('POST', self::CREATE_PATH, $body);

        return self::fromArray($response);
    }

    /**
     * Recupera la rappresentazione sintetica di un PEM lato mf2.
     *
     * @param string $serialNumber numero seriale del PEM
     *
     * @throws \InvalidArgumentException se serialNumber è vuoto
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return PemBasicOutput il PEM
     */
    public static function summary(string $serialNumber): PemBasicOutput
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }

        $response = self::client()->request('GET', sprintf(self::MF2_GET_PATH_FORMAT, rawurlencode($serialNumber)));

        return PemBasicOutput::fromArray($response);
    }

    /**
     * Recupera l'elenco dei PEM di un merchant (lato mf2).
     *
     * @param string $merchantUuid UUID del merchant (RFC 4122)
     * @param int $page numero di pagina (default 1)
     * @param int $itemsPerPage dimensione della pagina (default 30, max 100)
     *
     * @throws \InvalidArgumentException se merchantUuid è malformato
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return array<int, PemBasicOutput> i PEM del merchant
     */
    public static function listForMerchant(string $merchantUuid, int $page = 1, int $itemsPerPage = 30): array
    {
        UuidValidator::assertValid($merchantUuid, 'merchant_uuid');

        $query = ['page' => $page, 'itemsPerPage' => $itemsPerPage];
        $path = sprintf(self::MF2_LIST_BY_MERCHANT_PATH_FORMAT, rawurlencode($merchantUuid));

        $response = self::client()->request('GET', $path . '?' . http_build_query($query));

        return array_map(
            static fn (mixed $item): PemBasicOutput => PemBasicOutput::fromArray((array) $item),
            $response,
        );
    }

    /**
     * Recupera la configurazione di stampa di un PEM.
     *
     * @param string $serialNumber numero seriale del PEM
     *
     * @throws \InvalidArgumentException se serialNumber è vuoto
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return PemConfigurationOutput la configurazione corrente
     */
    public static function configuration(string $serialNumber): PemConfigurationOutput
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }

        $response = self::client()->request(
            'GET',
            sprintf(self::MF2_CONFIGURATION_PATH_FORMAT, rawurlencode($serialNumber)),
        );

        return PemConfigurationOutput::fromArray($response);
    }

    /**
     * Sostituisce l'intera configurazione di stampa di un PEM.
     * Tutti i campi della configurazione sono richiesti.
     * Attenzione: cambiare `receipt_format` elimina il logo configurato, che dovrà essere ricaricato
     * con `Pem::uploadConfigurationLogo()`.
     *
     * @param string $serialNumber numero seriale del PEM
     * @param PemConfigurationInput $input la nuova configurazione completa
     *
     * @throws \InvalidArgumentException se serialNumber è vuoto
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return PemConfigurationOutput la configurazione aggiornata
     */
    public static function updateConfiguration(string $serialNumber, PemConfigurationInput $input): PemConfigurationOutput
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }

        $response = self::client()->request(
            'PUT',
            sprintf(self::MF2_CONFIGURATION_PATH_FORMAT, rawurlencode($serialNumber)),
            $input->toArray(),
        );

        return PemConfigurationOutput::fromArray($response);
    }

    /**
     * Scarica il logo configurato per un PEM, come immagine PNG.
     *
     * @param string $serialNumber numero seriale del PEM
     *
     * @throws \InvalidArgumentException se serialNumber è vuoto
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return string il contenuto binario dell'immagine PNG
     */
    public static function configurationLogo(string $serialNumber): string
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }

        $result = self::client()->requestRaw(
            'GET',
            sprintf(self::MF2_CONFIGURATION_LOGO_PATH_FORMAT, rawurlencode($serialNumber)),
        );

        return $result['body'];
    }

    /**
     * Carica o sostituisce il logo di un PEM come immagine PNG (Content-Type: image/png).
     * L'immagine viene convertita in bianco e nero e adattata al formato scontrino del PEM.
     * Risposta attesa: 204 No Content.
     *
     * @param string $serialNumber numero seriale del PEM
     * @param string $pngBytes contenuto binario del file PNG
     *
     * @throws \InvalidArgumentException se serialNumber o pngBytes sono vuoti
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     */
    public static function uploadConfigurationLogo(string $serialNumber, string $pngBytes): void
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }
        if ($pngBytes === '') {
            throw new \InvalidArgumentException('pngBytes: value cannot be empty');
        }

        self::client()->requestRaw(
            'PUT',
            sprintf(self::MF2_CONFIGURATION_LOGO_PATH_FORMAT, rawurlencode($serialNumber)),
            rawBody: $pngBytes,
            contentType: 'image/png',
        );
    }

    /**
     * Elimina il logo configurato per un PEM (DELETE /v1/mf2/pems/{serial_number}/configuration/logo).
     * Risposta attesa: 204 No Content.
     *
     * @param string $serialNumber numero seriale del PEM
     *
     * @throws \InvalidArgumentException se serialNumber è vuoto
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     */
    public static function deleteConfigurationLogo(string $serialNumber): void
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }

        self::client()->request(
            'DELETE',
            sprintf(self::MF2_CONFIGURATION_LOGO_PATH_FORMAT, rawurlencode($serialNumber)),
        );
    }

    /**
     * Dismette un PEM presso l'Agenzia delle Entrate (POST /v1/mf2/pems/{serial_number}/discard).
     * Risposta attesa: 202 Accepted senza body. Per leggere lo stato aggiornato, chiamare `Pem::summary()`.
     *
     * @param string $serialNumber numero seriale del PEM
     * @param PemDiscardReason $reason motivazione della dismissione
     *
     * @throws \InvalidArgumentException se serialNumber è vuoto
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     */
    public static function discard(string $serialNumber, PemDiscardReason $reason): void
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }

        self::client()->request(
            'POST',
            sprintf(self::MF2_DISCARD_PATH_FORMAT, rawurlencode($serialNumber)),
            ['reason' => $reason->value],
        );
    }

    /**
     * Recupera l'elenco degli Emergency Report caricati per un PEM (lato mf2).
     *
     * @param string $serialNumber numero seriale del PEM
     * @param int $page numero di pagina (default 1)
     * @param int $itemsPerPage dimensione della pagina (default 30, max 100)
     *
     * @throws \InvalidArgumentException se serialNumber è vuoto
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return array<int, EmergencyReportOutput> gli emergency report caricati
     */
    public static function listEmergencyReports(string $serialNumber, int $page = 1, int $itemsPerPage = 30): array
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }

        $query = ['page' => $page, 'itemsPerPage' => $itemsPerPage];
        $path = sprintf(self::MF2_EMERGENCY_REPORTS_PATH_FORMAT, rawurlencode($serialNumber));

        $response = self::client()->request('GET', $path . '?' . http_build_query($query));

        return array_map(
            static fn (mixed $item): EmergencyReportOutput => EmergencyReportOutput::fromArray((array) $item),
            $response,
        );
    }

    /**
     * Recupera un Emergency Report tramite il suo identificativo (lato mf2).
     *
     * @param string $serialNumber numero seriale del PEM
     * @param string $id identificativo dell'emergency report
     *
     * @throws \InvalidArgumentException se serialNumber o id sono vuoti
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return EmergencyReportOutput l'emergency report
     */
    public static function getEmergencyReport(string $serialNumber, string $id): EmergencyReportOutput
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }
        if ($id === '') {
            throw new \InvalidArgumentException('id: value cannot be empty');
        }

        $response = self::client()->request(
            'GET',
            sprintf(self::MF2_EMERGENCY_REPORT_PATH_FORMAT, rawurlencode($serialNumber), rawurlencode($id)),
        );

        return EmergencyReportOutput::fromArray($response);
    }

    /**
     * Carica un Emergency Report per il PEM indicato (lato mf2).
     *
     * @param string $serialNumber numero seriale del PEM
     * @param EmergencyReportCreateInput $input il report da caricare
     *
     * @throws \InvalidArgumentException se serialNumber è vuoto
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return EmergencyReportOutput l'emergency report creato
     */
    public static function createEmergencyReport(string $serialNumber, EmergencyReportCreateInput $input): EmergencyReportOutput
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }

        $response = self::client()->request(
            'POST',
            sprintf(self::MF2_EMERGENCY_REPORTS_PATH_FORMAT, rawurlencode($serialNumber)),
            $input->toArray(),
        );

        return EmergencyReportOutput::fromArray($response);
    }

    /**
     * Scarica l'XML di un Emergency Report (lato mf2).
     *
     * @param string $serialNumber numero seriale del PEM
     * @param string $id identificativo dell'emergency report
     *
     * @throws \InvalidArgumentException se serialNumber o id sono vuoti
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return string contenuto XML dell'emergency report
     */
    public static function downloadEmergencyReport(string $serialNumber, string $id): string
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }
        if ($id === '') {
            throw new \InvalidArgumentException('id: value cannot be empty');
        }

        $result = self::client()->requestRaw(
            'GET',
            sprintf(
                self::MF2_EMERGENCY_REPORT_DOWNLOAD_PATH_FORMAT,
                rawurlencode($serialNumber),
                rawurlencode($id),
            ),
        );

        return $result['body'];
    }

    /**
     * Scarica l'XML dell'esito AdE di un Emergency Report (lato mf2).
     *
     * @param string $serialNumber numero seriale del PEM
     * @param string $id identificativo dell'emergency report
     *
     * @throws \InvalidArgumentException se serialNumber o id sono vuoti
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return string contenuto XML dell'esito dell'Agenzia delle Entrate
     */
    public static function downloadEmergencyReportResult(string $serialNumber, string $id): string
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }
        if ($id === '') {
            throw new \InvalidArgumentException('id: value cannot be empty');
        }

        $result = self::client()->requestRaw(
            'GET',
            sprintf(
                self::MF2_EMERGENCY_REPORT_RESULT_PATH_FORMAT,
                rawurlencode($serialNumber),
                rawurlencode($id),
            ),
        );

        return $result['body'];
    }

    /**
     * Recupera un PEM tramite il suo numero seriale.
     *
     * @param string $serialNumber numero seriale del PEM
     *
     * @throws \InvalidArgumentException se serialNumber è vuoto
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return PemDetailedOutput il PEM con status, address, journalStatus e registrationKey
     */
    public static function get(string $serialNumber): PemDetailedOutput
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }

        $response = self::client()->request('GET', sprintf(self::GET_PATH_FORMAT, rawurlencode($serialNumber)));

        return PemDetailedOutput::fromArray($response);
    }

    /**
     * Attiva un PEM tramite il suo numero seriale e la chiave di registrazione.
     * La risposta è 202 con body vuoto: non c'è nulla da idratare.
     *
     * @param string $serialNumber numero seriale del PEM
     * @param string $registrationKey chiave di registrazione ottenuta alla creazione
     *
     * @throws \InvalidArgumentException se serialNumber o registrationKey sono vuoti
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     */
    public static function activate(string $serialNumber, string $registrationKey): void
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }
        if ($registrationKey === '') {
            throw new \InvalidArgumentException('registration_key: value cannot be empty');
        }

        self::client()->request(
            'POST',
            sprintf(self::ACTIVATION_PATH_FORMAT, rawurlencode($serialNumber)),
            ['registration_key' => $registrationKey],
        );
    }

    /**
     * Recupera l'elenco dei PEM del merchant autenticato.
     *
     * @param ?PEMStatus $status filtro opzionale per stato
     * @param int $page numero di pagina (default 1)
     * @param int $size dimensione della pagina (default 30)
     *
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return PagePemOutput la pagina di risultati
     */
    public static function list(?PEMStatus $status = null, int $page = 1, int $size = 30): PagePemOutput
    {
        $query = ['page' => $page, 'size' => $size];
        if ($status !== null) {
            $query['status'] = $status->value;
        }

        $response = self::client()->request('GET', self::LIST_PATH . '?' . http_build_query($query));

        return PagePemOutput::fromArray($response);
    }

    /**
     * Recupera lo stato di telemetria completo di un PEM. Richiede mTLS.
     *
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return TelemetryOutput lo stato di telemetria
     */
    public static function telemetry(): TelemetryOutput
    {
        $response = self::client()->request(
            'GET',
            self::TELEMETRY_PATH_FORMAT,
        );

        return TelemetryOutput::fromArray($response);
    }

    /**
     * Esegue la chiusura fiscale giornaliera (chiusura di cassa) del Journal attivo.
     *
     * @param string $serialNumber numero seriale del PEM
     *
     * @throws \InvalidArgumentException se serialNumber è vuoto
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     */
    public static function close(string $serialNumber): void
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }

        self::client()->request('POST', sprintf(self::CLOSE_PATH_FORMAT, rawurlencode($serialNumber)));
    }

    /**
     * Comunica un periodo di inattività del PEM. Richiede mTLS.
     * Risposta attesa: 202 Accepted (invio asincrono verso AdE). Ripetere lo stesso periodo
     * (stesso PEM, start_at e end_at) è idempotente e restituisce nuovamente 202 senza effetti.
     * Errori di validazione (es. end_at non successivo a start_at) sollevano AcubeValidationException (422).
     *
     * @param string $serialNumber numero seriale del PEM
     * @param InactivityPeriodInput $input il periodo di inattività da comunicare
     *
     * @throws \InvalidArgumentException se serialNumber è vuoto
     * @throws Exceptions\AcubeValidationException se i dati del periodo non sono validi (422)
     * @throws Exceptions\AcubeConflictException se il PEM non è online (409)
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna altro errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     */
    public static function communicateInactivityPeriod(string $serialNumber, InactivityPeriodInput $input): void
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }

        self::client()->request(
            'POST',
            sprintf(self::INACTIVITY_PERIOD_PATH_FORMAT, rawurlencode($serialNumber)),
            $input->toArray(),
        );
    }

    /**
     * Comunica un periodo di offline del PEM. Richiede mTLS.
     *
     * @param string $serialNumber numero seriale del PEM
     * @param PemOfflineRequest $input il periodo di offline da comunicare
     *
     * @throws \InvalidArgumentException se serialNumber è vuoto
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore (es. datetime nel futuro)
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     */
    public static function communicateOfflinePeriod(string $serialNumber, PemOfflineRequest $input): void
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }

        self::client()->request(
            'POST',
            sprintf(self::OFFLINE_PERIOD_PATH_FORMAT, rawurlencode($serialNumber)),
            $input->toArray(),
        );
    }

    /**
     * Carica un Emergency Report per il PEM indicato.
     *
     * @param string $serialNumber numero seriale del PEM
     * @param EmergencyReportInput $input il report da caricare
     *
     * @throws \InvalidArgumentException se serialNumber è vuoto
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     */
    public static function uploadEmergencyReport(string $serialNumber, EmergencyReportInput $input): void
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }

        self::client()->request(
            'POST',
            sprintf(self::EMERGENCY_REPORT_PATH_FORMAT, rawurlencode($serialNumber)),
            $input->toArray(),
        );
    }

    /**
     * Scarica i dati memorizzati nel PEM nelle ultime 48 ore, come archivio ZIP.
     *
     * @param string $serialNumber numero seriale del PEM
     *
     * @throws \InvalidArgumentException se serialNumber è vuoto
     * @throws Exceptions\AcubeException (e sottoclassi) se l'API ritorna errore
     * @throws Exceptions\AcubeTransportException se la rete fallisce
     *
     * @return string il contenuto binario dell'archivio ZIP
     */
    public static function downloadData(string $serialNumber): string
    {
        if ($serialNumber === '') {
            throw new \InvalidArgumentException('serial_number: value cannot be empty');
        }

        $result = self::client()->requestRaw(
            'GET',
            sprintf(self::DOWNLOAD_DATA_PATH_FORMAT, rawurlencode($serialNumber)),
        );

        return $result['body'];
    }
}
