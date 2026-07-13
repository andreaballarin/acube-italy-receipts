<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Tests;

use AndreaBallarin\ACubeItalyReceipts\{Client, Environment};
use AndreaBallarin\ACubeItalyReceipts\Exceptions\{AcubeConflictException, AcubeServiceUnavailableException};
use AndreaBallarin\ACubeItalyReceipts\Tests\Support\FakeStorageDisk;
use PHPUnit\Framework\TestCase;

/**
 * Test per Client: risoluzione baseUri/porta, gestione body vuoto, mapping errori.
 */
class ClientTest extends TestCase
{
    /** @var string[] directory temporanee create nei test, pulite in tearDown() */
    private array $tempDirs = [];

    #[\Override]
    protected function tearDown(): void
    {
        foreach ($this->tempDirs as $dir) {
            self::removeDirectory($dir);
        }
        $this->tempDirs = [];
    }

    private function makeTempDir(): string
    {
        $dir = sys_get_temp_dir() . '/acube-client-test-' . bin2hex(random_bytes(6));
        $this->tempDirs[] = $dir;

        return $dir;
    }

    private static function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $items = scandir($dir);
        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $dir . '/' . $item;
            is_dir($path) ? self::removeDirectory($path) : unlink($path);
        }

        rmdir($dir);
    }

    /**
     * Test: senza mTLS configurato, la richiesta non usa la porta 444.
     */
    public function testRequestWithoutMtlsDoesNotAppendPort444(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(200, [], json_encode(['ok' => true], JSON_THROW_ON_ERROR));
        $fakeClient = new Support\FakePsr18Client([$response]);

        $client = new Client(
            bearerToken: 'token',
            environment: Environment::Sandbox,
            httpClient: $fakeClient,
        );

        $client->request('GET', '/mf2/merchants/foo');

        $uri = (string) $fakeClient->lastRequest?->getUri();
        $this->assertStringContainsString('ereceipts-it-sandbox.acubeapi.com', $uri);
        $this->assertStringNotContainsString(':444', $uri);
    }

    /**
     * Test: con mTLS configurato, la richiesta usa la porta 444.
     */
    public function testRequestWithMtlsCertPathAppendsPort444(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(200, [], json_encode(['ok' => true], JSON_THROW_ON_ERROR));
        $fakeClient = new Support\FakePsr18Client([$response]);

        $client = new Client(
            bearerToken: 'token',
            environment: Environment::Sandbox,
            mtlsCertPath: '/path/to/cert.pem',
            mtlsKeyPath: '/path/to/key.pem',
            httpClient: $fakeClient,
        );

        $client->request('POST', '/mf1/receipts', ['items' => []]);

        $uri = (string) $fakeClient->lastRequest?->getUri();
        $this->assertStringContainsString('ereceipts-it-sandbox.acubeapi.com:444', $uri);
    }

    /**
     * Test: un body vuoto (es. 202 di PEM activation) non lancia JsonException e ritorna [].
     */
    public function testRequestWithEmptyBodyDoesNotThrowJsonException(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(202, [], '');
        $fakeClient = new Support\FakePsr18Client([$response]);

        $client = new Client(
            bearerToken: 'token',
            environment: Environment::Sandbox,
            httpClient: $fakeClient,
        );

        $result = $client->request('POST', '/mf1/pems/A2F4-000001/activation/', ['registration_key' => 'key']);

        $this->assertSame([], $result);
    }

    /**
     * Test: status 409 viene mappato a AcubeConflictException.
     */
    public function testStatus409MapsToConflictException(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            409,
            ['Content-Type' => 'application/json'],
            json_encode([
                'type' => '/errors/409',
                'title' => 'Conflict',
                'status' => 409,
                'detail' => 'vat_number already exists',
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new Support\FakePsr18Client([$response]);

        $client = new Client(
            bearerToken: 'token',
            environment: Environment::Sandbox,
            httpClient: $fakeClient,
        );

        $this->expectException(AcubeConflictException::class);
        $client->request('POST', '/mf2/merchants', ['vat_number' => '12345678901']);
    }

    /**
     * Test: status 503 viene mappato a AcubeServiceUnavailableException con Retry-After.
     */
    public function testStatus503MapsToServiceUnavailableWithRetryAfter(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            503,
            ['Content-Type' => 'application/json', 'Retry-After' => '30'],
            json_encode([
                'type' => '/errors/503',
                'title' => 'Service Unavailable',
                'status' => 503,
                'detail' => 'Try again later',
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new Support\FakePsr18Client([$response]);

        $client = new Client(
            bearerToken: 'token',
            environment: Environment::Sandbox,
            httpClient: $fakeClient,
        );

        try {
            $client->request('GET', '/mf1/receipts/39f65b28-b1fa-401b-ad58-0addcaef7162');
            $this->fail('Expected AcubeServiceUnavailableException to be thrown');
        } catch (AcubeServiceUnavailableException $e) {
            $this->assertSame(30, $e->retryAfterSeconds);
        }
    }

    /**
     * Test: con callDumpStorage impostato a un path locale, una POST /mf1/receipts
     * produce un file di dump con l'Authorization redatto e senza il token in chiaro.
     */
    public function testRequestWritesDumpFileWithRedactedAuthorizationWhenCallDumpStorageIsSet(): void
    {
        $dir = $this->makeTempDir();
        $response = new \GuzzleHttp\Psr7\Response(
            201,
            ['Content-Type' => 'application/json'],
            json_encode(['uuid' => 'abc-123', 'document_number' => '0001-0001'], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new Support\FakePsr18Client([$response]);

        $client = new Client(
            bearerToken: 'super-secret-token',
            environment: Environment::Sandbox,
            httpClient: $fakeClient,
            callDumpStorage: $dir,
        );

        $client->request('POST', '/mf1/receipts', ['items' => []]);

        $files = glob($dir . '/*.json');
        $this->assertNotFalse($files);
        $this->assertCount(1, $files);

        $contents = (string) file_get_contents($files[0]);
        $this->assertStringNotContainsString('super-secret-token', $contents);

        $decoded = json_decode($contents, associative: true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(['***REDACTED***'], $decoded['request']['headers']['Authorization']);
    }

    /**
     * Test: senza callDumpStorage (default), nessun file di dump viene scritto (regressione).
     */
    public function testRequestWithoutCallDumpStorageWritesNoFiles(): void
    {
        $dir = $this->makeTempDir();
        $response = new \GuzzleHttp\Psr7\Response(200, [], json_encode(['ok' => true], JSON_THROW_ON_ERROR));
        $fakeClient = new Support\FakePsr18Client([$response]);

        $client = new Client(
            bearerToken: 'token',
            environment: Environment::Sandbox,
            httpClient: $fakeClient,
        );

        $client->request('GET', '/mf2/merchants/foo');

        $this->assertDirectoryDoesNotExist($dir);
    }

    /**
     * Test: con callDumpStorage impostato a un oggetto storage-like (simula un disco Laravel),
     * la chiamata invoca put() sul disco fake invece di scrivere su filesystem.
     */
    public function testRequestWritesDumpToObjectStorageWhenCallDumpStorageIsAnObject(): void
    {
        $disk = new FakeStorageDisk();
        $response = new \GuzzleHttp\Psr7\Response(201, [], json_encode(['uuid' => 'abc-123'], JSON_THROW_ON_ERROR));
        $fakeClient = new Support\FakePsr18Client([$response]);

        $client = new Client(
            bearerToken: 'token',
            environment: Environment::Sandbox,
            httpClient: $fakeClient,
            callDumpStorage: $disk,
            callDumpPath: 'acube-calls',
        );

        $client->request('POST', '/mf1/receipts', ['items' => []]);

        $this->assertCount(1, $disk->written);
        $writtenPath = array_keys($disk->written)[0];
        $this->assertStringStartsWith('acube-calls/', $writtenPath);
    }

    /**
     * Test: il body della richiesta di creazione Merchant (contiene "password") viene
     * redatto nel dump, non scritto in chiaro.
     */
    public function testRequestBodyPasswordIsRedactedInDump(): void
    {
        $dir = $this->makeTempDir();
        $response = new \GuzzleHttp\Psr7\Response(
            201,
            ['Content-Type' => 'application/json'],
            json_encode(['uuid' => 'merchant-uuid'], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new Support\FakePsr18Client([$response]);

        $client = new Client(
            bearerToken: 'token',
            environment: Environment::Sandbox,
            httpClient: $fakeClient,
            callDumpStorage: $dir,
        );

        $client->request('POST', '/mf2/merchants', ['vat_number' => '12345678901', 'password' => 'MerchantP4$$w0rd']);

        $files = glob($dir . '/*.json');
        $this->assertNotFalse($files);
        $contents = (string) file_get_contents($files[0]);

        $this->assertStringNotContainsString('MerchantP4$$w0rd', $contents);
        $this->assertStringContainsString('***REDACTED***', $contents);
    }

    /**
     * Test: un fallimento di scrittura del dump (disco configurato per sollevare) non fa
     * fallire la chiamata API reale.
     */
    public function testRequestSucceedsEvenWhenDumpWriteFails(): void
    {
        $disk = new FakeStorageDisk();
        $disk->throwOnPut();
        $response = new \GuzzleHttp\Psr7\Response(200, [], json_encode(['ok' => true], JSON_THROW_ON_ERROR));
        $fakeClient = new Support\FakePsr18Client([$response]);

        $client = new Client(
            bearerToken: 'token',
            environment: Environment::Sandbox,
            httpClient: $fakeClient,
            callDumpStorage: $disk,
        );

        $result = $client->request('GET', '/mf2/merchants/foo');

        $this->assertSame(['ok' => true], $result);
    }
}
