<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Tests;

use AndreaBallarin\ACubeItalyReceipts\{Client, Environment};
use AndreaBallarin\ACubeItalyReceipts\Exceptions\{AcubeConflictException, AcubeServiceUnavailableException};
use PHPUnit\Framework\TestCase;

/**
 * Test per Client: risoluzione baseUri/porta, gestione body vuoto, mapping errori.
 */
class ClientTest extends TestCase
{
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
}
