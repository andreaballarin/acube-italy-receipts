<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts;

use AndreaBallarin\ACubeItalyReceipts\Exceptions\{
    AcubeApiException,
    AcubeAuthenticationException,
    AcubeAuthorizationException,
    AcubeConflictException,
    AcubeException,
    AcubeNotFoundException,
    AcubeServiceUnavailableException,
    AcubeServerException,
    AcubeTransportException,
    AcubeValidationException,
};
use AndreaBallarin\ACubeItalyReceipts\ValueObjects\ProblemDetails;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Psr7\HttpFactory;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface as Psr18ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Client centralizzato per le API Acube eReceipts.
 *
 * Gestisce la configurazione globale (ambiente, credenziali, timeout),
 * le richieste HTTP (PSR-18), e il mapping degli errori in eccezioni custom.
 *
 * **Utilizzo base (statico, via ApiResource::setClient()):**
 * ```php
 * $client = new Client(
 *     bearerToken: 'your-jwt-token',
 *     environment: Environment::Sandbox,
 *     mtlsCertPath: '/path/to/cert.pem',
 *     mtlsKeyPath: '/path/to/key.pem',
 * );
 * Receipt::setClient($client);
 * $receipt = Receipt::create($draft);
 * ```
 *
 * **Utilizzo instance-based (DI-friendly):**
 * ```php
 * $receipt = new Receipt(
 *     client: $client,
 *     // ... properties
 * );
 * $saved = $receipt->create($draft); // usa il client iniettato
 * ```
 *
 * **Logging (PSR-3):**
 * Se inietti un LoggerInterface, il Client registra:
 * - Ogni richiesta POST critica (crea scontrino)
 * - Errori di API (status ≥400)
 * - Errori di trasporto
 *
 * Senza logger iniettato, usa NullLogger (silent).
 *
 * **Nota su mTLS e porta 444:**
 * Un sottoinsieme degli endpoint `/mf1/*` richiede mTLS ed è esposto sulla porta `444`:
 * `/mf1/receipts*` (tutte le operazioni su Receipt/ReceiptDetails), `/mf1/notifications`,
 * `/mf1/pems/{serial_number}/receipts`, `/mf1/pems/{serial_number}/telemetry`,
 * `/mf1/pems/{serial_number}/inactivity-period` e `/mf1/pems/{serial_number}/offline-period`.
 * Quando `mtlsCertPath` è configurato, questo Client usa automaticamente `:444`.
 * Gli altri endpoint (`/mf2/merchants`, `/mf2/pems`, `/mf1/cashiers`, `/mf1/pems` list/get/close/
 * activation/emergency-reports/download-data, `/mf1/cash-registers`) NON richiedono mTLS e usano
 * la porta standard: costruisci un Client **separato** (senza mtlsCertPath/mtlsKeyPath) per quelle
 * chiamate. Ricorda di richiamare `ApiResource::setClient()` ogni volta che cambi Client, dato che
 * tutte le resource condividono lo stesso slot statico.
 */
final readonly class Client
{
    private const string SANDBOX_BASE_URI = 'https://ereceipts-it-sandbox.acubeapi.com';
    private const string PRODUCTION_BASE_URI = 'https://ereceipts-it.acubeapi.com';
    private const int MTLS_PORT = 444;

    private string $baseUri;
    private Psr18ClientInterface $httpClient;
    private RequestFactoryInterface $requestFactory;
    private StreamFactoryInterface $streamFactory;
    private LoggerInterface $logger;

    /**
     * @param string $bearerToken token JWT per l'autenticazione Bearer
     * @param Environment $environment ambiente (Sandbox o Production)
     * @param ?string $mtlsCertPath path al certificato client (per TLS mutuale)
     * @param ?string $mtlsKeyPath path alla chiave privata client (per TLS mutuale)
     * @param ?string $mtlsKeyPassphrase passphrase della chiave privata (opzionale)
     * @param ?Psr18ClientInterface $httpClient client PSR-18 custom; se null usa Guzzle di default
     * @param ?RequestFactoryInterface $requestFactory factory PSR-17; se null usa Guzzle di default
     * @param ?StreamFactoryInterface $streamFactory factory PSR-17; se null usa Guzzle di default
     * @param float $timeout timeout in secondi per le richieste HTTP (default 30.0)
     * @param ?LoggerInterface $logger logger PSR-3; se null usa NullLogger (silent)
     *
     * **Nota su mTLS:** Se inietti un custom `$httpClient`, la configurazione mTLS
     * (cert/key) è a tuo carico — non verrà applicata automaticamente.
     * Solo il Guzzle di default lo supporta.
     */
    public function __construct(
        private string $bearerToken,
        private Environment $environment = Environment::Sandbox,
        private ?string $mtlsCertPath = null,
        private ?string $mtlsKeyPath = null,
        private ?string $mtlsKeyPassphrase = null,
        ?Psr18ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
        private float $timeout = 30.0,
        ?LoggerInterface $logger = null,
    ) {
        $baseUri = match ($this->environment) {
            Environment::Sandbox => self::SANDBOX_BASE_URI,
            Environment::Production => self::PRODUCTION_BASE_URI,
        };

        // Gli endpoint mTLS (/mf1/receipts*) sono esposti sulla porta 444.
        if ($this->mtlsCertPath !== null) {
            $baseUri .= ':' . self::MTLS_PORT;
        }

        $this->baseUri = $baseUri;

        $this->httpClient = $httpClient ?? new GuzzleClient($this->buildGuzzleOptions());
        $this->requestFactory = $requestFactory ?? new HttpFactory();
        $this->streamFactory = $streamFactory ?? new HttpFactory();
        $this->logger = $logger ?? new NullLogger();
    }

    /**
     * Costruisce le opzioni di configurazione per il Guzzle client di default.
     * (Privato per permettere test tramite ReflectionMethod senza una getter public)
     *
     * @return array<string, mixed>
     */
    private function buildGuzzleOptions(): array
    {
        $options = ['timeout' => $this->timeout];

        if ($this->mtlsCertPath !== null) {
            $options['cert'] = $this->mtlsCertPath;
        }
        if ($this->mtlsKeyPath !== null) {
            $options['ssl_key'] = $this->mtlsKeyPassphrase !== null
                ? [$this->mtlsKeyPath, $this->mtlsKeyPassphrase]
                : $this->mtlsKeyPath;
        }

        return $options;
    }

    /**
     * Esegue una richiesta HTTP autenticata all'API Acube.
     *
     * @param string $method HTTP method (GET, POST, PUT, PATCH, DELETE, ecc.)
     * @param string $path path relativo al baseUri (es. "/mf1/receipts")
     * @param ?array<string, mixed> $jsonBody body opzionale da serializzare a JSON
     *
     * @throws AcubeException (e sottoclassi) se la risposta è un errore API (status ≥400)
     * @throws AcubeTransportException se la richiesta fallisce a livello di trasporto (no rete, timeout, ecc.)
     *
     * @return array<string, mixed> il body decodificato da JSON in caso di successo
     */
    public function request(string $method, string $path, ?array $jsonBody = null): array
    {
        // Costruisce la richiesta PSR-7
        $request = $this->requestFactory
            ->createRequest($method, $this->baseUri . $path)
            ->withHeader('Authorization', 'Bearer ' . $this->bearerToken)
            ->withHeader('Accept', 'application/json');

        // Aggiunge il body se presente
        if ($jsonBody !== null) {
            $body = json_encode($jsonBody, JSON_THROW_ON_ERROR);
            $request = $request
                ->withHeader('Content-Type', 'application/json')
                ->withBody($this->streamFactory->createStream($body));

            // Log delle richieste POST critiche (creazione documenti)
            if ($method === 'POST' && str_contains($path, 'receipts')) {
                $this->logger->info('Creating Acube document', [
                    'method' => $method,
                    'path' => $path,
                    'itemCount' => count($jsonBody['items'] ?? []),
                ]);
            }
        }

        // Invia la richiesta
        try {
            $response = $this->httpClient->sendRequest($request);
        } catch (ClientExceptionInterface $e) {
            $this->logger->error('Acube transport error', [
                'method' => $method,
                'path' => $path,
                'error' => $e->getMessage(),
            ]);
            throw new AcubeTransportException($e->getMessage(), previous: $e);
        }

        // Decodifica il response body (alcune risposte, es. 202 di PEM activation, hanno body vuoto)
        $status = $response->getStatusCode();
        $bodyContent = (string) $response->getBody();
        $decoded = $bodyContent === ''
            ? []
            : (json_decode($bodyContent, associative: true, flags: JSON_THROW_ON_ERROR) ?? []);

        // Se l'HTTP status indica errore, solleva l'eccezione appropriata
        if ($status >= 400) {
            $this->logger->warning('Acube API error', [
                'status' => $status,
                'path' => $path,
                'detail' => $decoded['detail'] ?? 'Unknown error',
            ]);
            throw $this->exceptionForStatus($status, $decoded, $response);
        }

        return $decoded;
    }

    /**
     * Esegue una richiesta HTTP autenticata e ritorna il body grezzo, senza tentare
     * la decodifica JSON. Usato per contenuti binari (PDF del receipt, ZIP dei dati del PEM).
     *
     * @param string $method HTTP method (tipicamente GET)
     * @param string $path path relativo al baseUri (es. "/mf1/receipts/{uuid}/pdf")
     *
     * @throws AcubeException (e sottoclassi) se la risposta è un errore API (status ≥400)
     * @throws AcubeTransportException se la richiesta fallisce a livello di trasporto
     *
     * @return array{body: string, contentType: string}
     */
    public function requestRaw(string $method, string $path): array
    {
        $request = $this->requestFactory
            ->createRequest($method, $this->baseUri . $path)
            ->withHeader('Authorization', 'Bearer ' . $this->bearerToken);

        try {
            $response = $this->httpClient->sendRequest($request);
        } catch (ClientExceptionInterface $e) {
            $this->logger->error('Acube transport error', [
                'method' => $method,
                'path' => $path,
                'error' => $e->getMessage(),
            ]);
            throw new AcubeTransportException($e->getMessage(), previous: $e);
        }

        $status = $response->getStatusCode();
        $bodyContent = (string) $response->getBody();

        if ($status >= 400) {
            $decoded = $bodyContent === ''
                ? []
                : (json_decode($bodyContent, associative: true, flags: JSON_THROW_ON_ERROR) ?? []);

            $this->logger->warning('Acube API error', [
                'status' => $status,
                'path' => $path,
                'detail' => $decoded['detail'] ?? 'Unknown error',
            ]);
            throw $this->exceptionForStatus($status, $decoded, $response);
        }

        return [
            'body' => $bodyContent,
            'contentType' => $response->getHeaderLine('Content-Type'),
        ];
    }

    /**
     * Mappa un HTTP status code in un'eccezione Acube specifica.
     *
     * @param int $status HTTP status code
     * @param array<string, mixed> $payload il body decodificato della risposta
     * @param ResponseInterface $response la risposta completa (per header come Retry-After)
     *
     * @return AcubeException un'eccezione appropriata (mai ritorna null)
     */
    private function exceptionForStatus(
        int $status,
        array $payload,
        ResponseInterface $response,
    ): AcubeException {
        $problem = ProblemDetails::fromArray($payload);

        return match (true) {
            $status === 401 => new AcubeAuthenticationException($problem),
            $status === 403 => new AcubeAuthorizationException($problem),
            $status === 404 => new AcubeNotFoundException($problem),
            $status === 409 => new AcubeConflictException($problem),
            $status === 422 => new AcubeValidationException($problem),
            $status === 503 => new AcubeServiceUnavailableException(
                $problem,
                $this->retryAfterSeconds($response),
            ),
            $status >= 500 => new AcubeServerException($problem),
            default => new AcubeApiException($problem), // 400 e altri status non mappati
        };
    }

    /**
     * Estrae il valore di Retry-After dall'header della risposta (se presente).
     *
     * @param ResponseInterface $response
     *
     * @return ?int secondi di attesa, oppure null se non presente
     */
    private function retryAfterSeconds(ResponseInterface $response): ?int
    {
        $header = $response->getHeaderLine('Retry-After');
        if ($header !== '' && ctype_digit($header)) {
            return (int) $header;
        }

        return null;
    }
}
