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
use AndreaBallarin\ACubeItalyReceipts\Internal\CallDumper;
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
 * **Nota su mTLS:**
 * Un sottoinsieme degli endpoint `/v1/mf1/*` richiede mTLS:
 * `/v1/mf1/receipts*` (tutte le operazioni su Receipt/ReceiptDetails), `/v1/mf1/notifications`,
 * `/v1/mf1/pems/telemetry`, `/v1/mf1/pems/{serial_number}/receipts`, 
 * `/v1/mf1/pems/{serial_number}/inactivity-period` e `/v1/mf1/pems/{serial_number}/offline-period`.
 * Gli altri endpoint (`/v1/mf2/merchants`, `/v1/mf2/pems`, `/v1/mf1/cashiers`, `/v1/mf1/pems` list/get/close/
 * activation/emergency-reports/download-data, `/v1/mf1/cash-registers`) NON richiedono mTLS.
 * Costruisci un Client **separato** (senza mtlsCertPath/mtlsKeyPath) per quelle chiamate non mTLS.
 * Ricorda di richiamare `ApiResource::setClient()` ogni volta che cambi Client, dato che
 * tutte le resource condividono lo stesso slot statico.
 */
final readonly class Client
{
    private const string SANDBOX_BASE_URI = 'https://ereceipts-it-sandbox.acubeapi.com';
    private const string PRODUCTION_BASE_URI = 'https://ereceipts-it.acubeapi.com';

    private string $baseUri;
    private Psr18ClientInterface $httpClient;
    private RequestFactoryInterface $requestFactory;
    private StreamFactoryInterface $streamFactory;
    private LoggerInterface $logger;
    private ?CallDumper $callDumper;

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
     * @param string|object|null $callDumpStorage se impostato, salva un file JSON per ogni chiamata HTTP
     *   (richiesta+risposta complete, per diagnosticare errori a posteriori): una stringa è trattata
     *   come path di una cartella locale; un oggetto deve esporre `put(string $path, string $contents)`
     *   (es. un disco Laravel `Storage::disk('tmp')`). `null` (default) disabilita la feature.
     * @param ?string $callDumpPath sottocartella/prefisso opzionale applicato allo storage dei dump
     *   (utile per isolare i dump in una sottocartella dedicata di un disco condiviso)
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
        string|object|null $callDumpStorage = null,
        ?string $callDumpPath = null,
    ) {
        $baseUri = match ($this->environment) {
            Environment::Sandbox => self::SANDBOX_BASE_URI,
            Environment::Production => self::PRODUCTION_BASE_URI,
        };

        $this->baseUri = $baseUri;

        $this->httpClient = $httpClient ?? new GuzzleClient($this->buildGuzzleOptions());
        $this->requestFactory = $requestFactory ?? new HttpFactory();
        $this->streamFactory = $streamFactory ?? new HttpFactory();
        $this->logger = $logger ?? new NullLogger();
        $this->callDumper = $callDumpStorage !== null ? new CallDumper($callDumpStorage, $callDumpPath) : null;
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
        $startedAt = hrtime(true);

        // Costruisce la richiesta PSR-7
        $request = $this->requestFactory
            ->createRequest($method, $this->baseUri . $path)
            ->withHeader('Authorization', 'Bearer ' . $this->bearerToken)
            ->withHeader('Accept', 'application/json');

        // Aggiunge il body se presente
        $requestBody = null;
        if ($jsonBody !== null) {
            $requestBody = json_encode($jsonBody, JSON_THROW_ON_ERROR);
            $request = $request
                ->withHeader('Content-Type', 'application/json')
                ->withBody($this->streamFactory->createStream($requestBody));

            // Log delle richieste POST critiche (creazione documenti)
            if ($method === 'POST' && str_contains($path, 'receipts')) {
                $this->logger->info('Creating Acube document', [
                    'method' => $method,
                    'path' => $path,
                    'itemCount' => count($jsonBody['items'] ?? []),
                ]);
            }
        }

        $requestHeaders = $request->getHeaders();

        // Invia la richiesta
        try {
            $response = $this->httpClient->sendRequest($request);
        } catch (ClientExceptionInterface $e) {
            $this->logger->error('Acube transport error', [
                'method' => $method,
                'path' => $path,
                'error' => $e->getMessage(),
            ]);
            $this->dumpCall($method, $path, $requestHeaders, $requestBody, $startedAt, error: $e->getMessage());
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
            $this->dumpCall(
                $method,
                $path,
                $requestHeaders,
                $requestBody,
                $startedAt,
                status: $status,
                responseHeaders: $response->getHeaders(),
                responseBody: $bodyContent,
            );
            throw $this->exceptionForStatus($status, $decoded, $response);
        }

        $this->dumpCall(
            $method,
            $path,
            $requestHeaders,
            $requestBody,
            $startedAt,
            status: $status,
            responseHeaders: $response->getHeaders(),
            responseBody: $bodyContent,
        );

        return $decoded;
    }

    /**
     * Esegue una richiesta HTTP autenticata e ritorna il body grezzo, senza tentare
     * la decodifica JSON. Usato per contenuti binari o XML (PDF del receipt, ZIP dei dati del PEM,
     * upload/download logo PNG, download XML di segnalazioni/SWID/emergency report).
     *
     * @param string $method HTTP method (tipicamente GET o PUT)
     * @param string $path path relativo al baseUri (es. "/v1/mf1/receipts/{uuid}/pdf")
     * @param ?string $rawBody body binario/grezzo opzionale da inviare (es. PNG per upload logo)
     * @param ?string $contentType header Content-Type da inviare con $rawBody (es. "image/png")
     *
     * @throws AcubeException (e sottoclassi) se la risposta è un errore API (status ≥400)
     * @throws AcubeTransportException se la richiesta fallisce a livello di trasporto
     *
     * @return array{body: string, contentType: string}
     */
    public function requestRaw(
        string $method,
        string $path,
        ?string $rawBody = null,
        ?string $contentType = null,
    ): array {
        $startedAt = hrtime(true);

        $request = $this->requestFactory
            ->createRequest($method, $this->baseUri . $path)
            ->withHeader('Authorization', 'Bearer ' . $this->bearerToken);

        if ($rawBody !== null) {
            if ($contentType !== null) {
                $request = $request->withHeader('Content-Type', $contentType);
            }
            $request = $request->withBody($this->streamFactory->createStream($rawBody));
        }

        $requestHeaders = $request->getHeaders();

        try {
            $response = $this->httpClient->sendRequest($request);
        } catch (ClientExceptionInterface $e) {
            $this->logger->error('Acube transport error', [
                'method' => $method,
                'path' => $path,
                'error' => $e->getMessage(),
            ]);
            $this->dumpCall($method, $path, $requestHeaders, null, $startedAt, error: $e->getMessage());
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
            $this->dumpCall(
                $method,
                $path,
                $requestHeaders,
                null,
                $startedAt,
                status: $status,
                responseHeaders: $response->getHeaders(),
                responseBody: $bodyContent,
            );
            throw $this->exceptionForStatus($status, $decoded, $response);
        }

        $contentType = $response->getHeaderLine('Content-Type');

        // Successo: non scrive il body binario (PDF/ZIP) nel dump, solo contentType/lunghezza.
        $this->dumpCall(
            $method,
            $path,
            $requestHeaders,
            null,
            $startedAt,
            status: $status,
            responseHeaders: $response->getHeaders(),
            binaryContentType: $contentType,
            binaryBodyLength: strlen($bodyContent),
        );

        return [
            'body' => $bodyContent,
            'contentType' => $contentType,
        ];
    }

    /**
     * Costruisce e salva (se `callDumpStorage` è configurato) il dump JSON di una chiamata HTTP.
     * Non solleva mai: un fallimento di scrittura viene solo loggato via PSR-3, senza interrompere
     * l'operazione reale.
     *
     * @param array<string, array<int, string>> $requestHeaders
     * @param ?array<string, array<int, string>> $responseHeaders
     */
    private function dumpCall(
        string $method,
        string $path,
        array $requestHeaders,
        ?string $requestBody,
        int $startedAt,
        ?int $status = null,
        ?array $responseHeaders = null,
        ?string $responseBody = null,
        ?string $error = null,
        ?string $binaryContentType = null,
        ?int $binaryBodyLength = null,
    ): void {
        if ($this->callDumper === null) {
            return;
        }

        $response = null;
        if ($status !== null) {
            $response = [
                'status' => $status,
                'headers' => CallDumper::redactHeaders($responseHeaders ?? []),
            ];

            if ($binaryContentType !== null) {
                $response['contentType'] = $binaryContentType;
                $response['bodyLength'] = $binaryBodyLength;
            } else {
                $response['body'] = $responseBody;
            }
        }

        $record = [
            'timestamp' => (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM),
            'durationMs' => round((hrtime(true) - $startedAt) / 1_000_000, 2),
            'request' => [
                'method' => $method,
                'url' => $this->baseUri . $path,
                'headers' => CallDumper::redactHeaders($requestHeaders),
                'body' => CallDumper::redactBodyJson($requestBody),
            ],
            'response' => $response,
            'error' => $error,
        ];

        try {
            $this->callDumper->dump($method, $path, $record);
        } catch (\Throwable $e) {
            $this->logger->warning('Failed to persist Acube call dump', ['error' => $e->getMessage()]);
        }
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
