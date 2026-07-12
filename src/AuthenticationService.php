<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts;

use AndreaBallarin\ACubeItalyReceipts\Exceptions\{
    AcubeAuthenticationException,
    AcubeException,
    AcubeTransportException,
};
use AndreaBallarin\ACubeItalyReceipts\Internal\JwtDecoder;
use AndreaBallarin\ACubeItalyReceipts\ValueObjects\ProblemDetails;
use Psr\SimpleCache\CacheInterface;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Psr7\HttpFactory;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface as Psr18ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Servizio per l'autenticazione presso Acube.
 * Gestisce il login (email + password) per ottenere un token JWT Bearer.
 *
 * L'endpoint di login non richiede mTLS, a differenza degli endpoint eReceipts.
 *
 * **Utilizzo base (login fresco, sempre rete):**
 * ```php
 * $auth = new AuthenticationService(environment: Environment::Sandbox);
 * $token = $auth->login(email: 'user@example.com', password: 'secret');
 *
 * $client = new Client(
 *     bearerToken: $token,
 *     environment: Environment::Sandbox,
 *     mtlsCertPath: '/path/to/cert.pem',
 *     mtlsKeyPath: '/path/to/key.pem',
 * );
 * ```
 *
 * **Utilizzo con cache TTL-aware (riusa il token finché valido):**
 * ```php
 * use Symfony\Component\Cache\Psr16Cache; // o qualsiasi Psr\SimpleCache\CacheInterface
 * use Symfony\Component\Cache\Adapter\ArrayAdapter;
 *
 * $cache = new Psr16Cache(new ArrayAdapter());
 *
 * $auth = new AuthenticationService(
 *     environment: Environment::Sandbox,
 *     cache: $cache,
 *     cacheLeewaySeconds: 30, // margine di sicurezza (default)
 * );
 *
 * // Prima chiamata: fetcha da rete, cachea il token
 * $token1 = $auth->loginCached(email: 'user@example.com', password: 'secret');
 *
 * // Successive chiamate entro la scadenza: ritorna il token cachato (nessuna rete)
 * $token2 = $auth->loginCached(email: 'user@example.com', password: 'secret');
 * assert($token1 === $token2);
 * ```
 */
final readonly class AuthenticationService
{
    private const string SANDBOX_BASE_URI = 'https://common-sandbox.api.acubeapi.com';
    private const string PRODUCTION_BASE_URI = 'https://common.api.acubeapi.com';

    private string $baseUri;
    private Psr18ClientInterface $httpClient;
    private RequestFactoryInterface $requestFactory;
    private StreamFactoryInterface $streamFactory;
    private LoggerInterface $logger;
    private ?CacheInterface $cache;
    private int $cacheLeewaySeconds;

    /**
     * @param Environment $environment ambiente (Sandbox o Production)
     * @param ?Psr18ClientInterface $httpClient client PSR-18 custom; se null usa Guzzle di default
     * @param ?RequestFactoryInterface $requestFactory factory PSR-17; se null usa Guzzle di default
     * @param ?StreamFactoryInterface $streamFactory factory PSR-17; se null usa Guzzle di default
     * @param float $timeout timeout in secondi per le richieste HTTP (default 30.0)
     * @param ?LoggerInterface $logger logger PSR-3; se null usa NullLogger (silent)
     * @param ?CacheInterface $cache cache PSR-16 per il caching TTL-aware del JWT; se null nessun caching
     * @param int $cacheLeewaySeconds margine di sicurezza (in secondi) sottratto alla scadenza per evitare token quasi-scaduti (default 30)
     */
    public function __construct(
        private Environment $environment = Environment::Sandbox,
        ?Psr18ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
        private float $timeout = 30.0,
        ?LoggerInterface $logger = null,
        ?CacheInterface $cache = null,
        int $cacheLeewaySeconds = 30,
    ) {
        $this->baseUri = match ($this->environment) {
            Environment::Sandbox => self::SANDBOX_BASE_URI,
            Environment::Production => self::PRODUCTION_BASE_URI,
        };

        $this->httpClient = $httpClient ?? new GuzzleClient(['timeout' => $this->timeout]);
        $this->requestFactory = $requestFactory ?? new HttpFactory();
        $this->streamFactory = $streamFactory ?? new HttpFactory();
        $this->logger = $logger ?? new NullLogger();
        $this->cache = $cache;
        $this->cacheLeewaySeconds = $cacheLeewaySeconds;
    }

    /**
     * Autentica un utente presso Acube e ritorna il token JWT Bearer.
     *
     * @param string $email indirizzo email dell'utente
     * @param string $password password dell'utente
     *
     * @throws \InvalidArgumentException se email o password sono vuote
     * @throws AcubeAuthenticationException se le credenziali sono invalide (401)
     * @throws AcubeException se la risposta è un errore API
     * @throws AcubeTransportException se la rete fallisce
     *
     * @return string il token JWT Bearer (senza il prefisso "Bearer ", solo il valore)
     */
    public function login(string $email, string $password): string
    {
        // Validazioni basic
        if ($email === '' || !str_contains($email, '@')) {
            throw new \InvalidArgumentException('email must be a valid email address');
        }
        if ($password === '') {
            throw new \InvalidArgumentException('password cannot be empty');
        }

        // Costruisce la richiesta
        $request = $this->requestFactory
            ->createRequest('POST', $this->baseUri . '/login')
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('Accept', 'application/json')
            ->withBody(
                $this->streamFactory->createStream(
                    json_encode([
                        'email' => $email,
                        'password' => $password,
                    ], JSON_THROW_ON_ERROR),
                ),
            );

        $this->logger->info('Acube login attempt', ['email' => $email]);

        // Invia la richiesta
        try {
            $response = $this->httpClient->sendRequest($request);
        } catch (ClientExceptionInterface $e) {
            $this->logger->error('Acube login transport error', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);
            throw new AcubeTransportException($e->getMessage(), previous: $e);
        }

        // Decodifica la risposta
        $status = $response->getStatusCode();
        $bodyContent = (string) $response->getBody();
        $decoded = json_decode($bodyContent, associative: true, flags: JSON_THROW_ON_ERROR) ?? [];

        // Se la risposta è un errore, solleva l'eccezione appropriata
        if ($status >= 400) {
            $this->logger->warning('Acube login failed', [
                'email' => $email,
                'status' => $status,
            ]);
            throw $this->exceptionForStatus($status, $decoded);
        }

        // Estrae il token dalla risposta
        // L'endpoint di login ritorna { "access_token": "jwt..." } o simile
        $token = $decoded['access_token'] ?? $decoded['token'] ?? null;
        if ($token === null) {
            throw new \RuntimeException('No access token in login response');
        }

        $this->logger->info('Acube login successful', ['email' => $email]);

        return (string) $token;
    }

    /**
     * Autentica un utente presso Acube con caching TTL-aware del JWT.
     *
     * Riusa il token cachato se presente e ancora valido (considerando il leeway),
     * altrimenti fetcha un token fresco e lo cachea fino alla scadenza.
     *
     * Se `$cache` non è stato iniettato nel costruttore, il comportamento è identico
     * a `login()` (sempre rete, nessun caching).
     *
     * @param string $email indirizzo email dell'utente
     * @param string $password password dell'utente
     *
     * @throws \InvalidArgumentException se email o password sono vuote
     * @throws AcubeAuthenticationException se le credenziali sono invalide (401)
     * @throws AcubeException se la risposta è un errore API
     * @throws AcubeTransportException se la rete fallisce
     *
     * @return string il token JWT Bearer (cachato o fresco)
     */
    public function loginCached(string $email, string $password): string
    {
        // Se non c'è cache, comportati come login() (nessun caching)
        if ($this->cache === null) {
            return $this->login($email, $password);
        }

        // Calcola la chiave di cache (hash per non esporre l'email in chiaro)
        $cacheKey = 'acube_jwt_' . hash('sha256', $this->environment->name . '|' . $email);

        // Prova a recuperare il token cachato
        $cachedToken = $this->cache->get($cacheKey);
        if ($cachedToken !== null) {
            return $cachedToken;
        }

        // Token non in cache (o scaduto): fetcha fresco
        $token = $this->login($email, $password);

        // Decodifica la scadenza e cachea il token fino a quel momento
        $expiration = JwtDecoder::decodeExpiration($token);
        if ($expiration !== null) {
            $ttl = $expiration - time() - $this->cacheLeewaySeconds;
            if ($ttl > 0) {
                $this->cache->set($cacheKey, $token, $ttl);
            }
        }

        return $token;
    }

    /**
     * Mappa un HTTP status code in un'eccezione Acube specifica.
     *
     * @param int $status HTTP status code
     * @param array<string, mixed> $payload il body decodificato della risposta
     *
     * @return AcubeException un'eccezione appropriata (mai ritorna null)
     */
    private function exceptionForStatus(int $status, array $payload): AcubeException
    {
        $problem = ProblemDetails::fromArray($payload);

        return match ($status) {
            401 => new AcubeAuthenticationException($problem),
            default => new AcubeException($problem),
        };
    }
}
