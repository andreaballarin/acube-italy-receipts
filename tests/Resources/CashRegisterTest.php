<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Tests\Resources;

use AndreaBallarin\ACubeItalyReceipts\Client;
use AndreaBallarin\ACubeItalyReceipts\Exceptions\AcubeNotFoundException;
use AndreaBallarin\ACubeItalyReceipts\Resources\CashRegister;
use AndreaBallarin\ACubeItalyReceipts\Tests\Support\FakePsr18Client;
use PHPUnit\Framework\TestCase;

/**
 * Test per CashRegister: creazione, unescape dei newline nel certificato/chiave, validazione locale.
 */
class CashRegisterTest extends TestCase
{
    /**
     * Test critico: Acube restituisce mtls_certificate/private_key con newline
     * DOPPIAMENTE escapati (letterale backslash+n nel testo, oltre al normale escaping JSON).
     * Costruiamo il body JSON grezzo con "\\n" nel sorgente PHP (che produce un backslash+n
     * letterale nella stringa PHP), lo mettiamo dentro una stringa JSON valida, e verifichiamo
     * che dopo l'hydration il valore contenga newline reali (non più backslash+n).
     */
    public function testCreateUnescapesDoubleEscapedNewlinesInCertificateAndKey(): void
    {
        // "\\n" in questa stringa PHP a doppi apici produce i 2 caratteri: backslash, n
        $certWithLiteralBackslashN = '-----BEGIN CERTIFICATE-----\nMIIB...AAA\n-----END CERTIFICATE-----';
        $keyWithLiteralBackslashN = '-----BEGIN RSA PRIVATE KEY-----\nMIIE...BBB\n-----END RSA PRIVATE KEY-----';

        // Verifica di partenza: la stringa PHP contiene davvero backslash+n letterale, non un newline vero
        $this->assertStringNotContainsString("\n", $certWithLiteralBackslashN);
        $this->assertStringContainsString('\n', $certWithLiteralBackslashN);

        $rawJson = json_encode([
            'uuid' => 'f69023bf-ee89-4d66-a7e7-9a65e4f365da',
            'pem_serial_number' => 'A2F4-000001',
            'name' => 'Cash register first floor',
            'mtls_certificate' => [
                'pem' => [
                    'certificate' => $certWithLiteralBackslashN,
                    'private_key' => $keyWithLiteralBackslashN,
                ],
                'pkcs12' => 'base64pkcs12',
                'pkcs12_password' => 'A2F4-000001',
            ],
        ], JSON_THROW_ON_ERROR);

        $response = new \GuzzleHttp\Psr7\Response(201, ['Content-Type' => 'application/json'], $rawJson);
        $fakeClient = new FakePsr18Client([$response]);

        CashRegister::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $cashRegister = CashRegister::create('A2F4-000001', 'Cash register first floor');

        $this->assertStringContainsString("\n", $cashRegister->mtlsCertificate);
        $this->assertStringNotContainsString('\n', $cashRegister->mtlsCertificate);
        $this->assertStringContainsString("\n", $cashRegister->privateKey);
        $this->assertStringNotContainsString('\n', $cashRegister->privateKey);
        $this->assertStringStartsWith("-----BEGIN CERTIFICATE-----\nMIIB", $cashRegister->mtlsCertificate);
        $this->assertSame('A2F4-000001', $cashRegister->pkcs12Password);
    }

    /**
     * Test: creazione invia path e body corretti.
     */
    public function testCreateSendsCorrectPathAndBody(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            201,
            ['Content-Type' => 'application/json'],
            json_encode([
                'uuid' => 'f69023bf-ee89-4d66-a7e7-9a65e4f365da',
                'pem_serial_number' => 'A2F4-000001',
                'name' => 'Cash register first floor',
                'mtls_certificate' => [
                    'pem' => [
                        'certificate' => 'CERT',
                        'private_key' => 'KEY',
                    ],
                    'pkcs12' => '',
                ],
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);

        CashRegister::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $cashRegister = CashRegister::create('A2F4-000001', 'Cash register first floor');

        $this->assertSame('f69023bf-ee89-4d66-a7e7-9a65e4f365da', $cashRegister->uuid);

        $lastRequest = $fakeClient->lastRequest;
        $this->assertNotNull($lastRequest);
        $this->assertSame('POST', $lastRequest->getMethod());
        $this->assertStringContainsString('/v1/mf1/cash-registers', (string) $lastRequest->getUri());

        $body = json_decode((string) $lastRequest->getBody(), associative: true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('A2F4-000001', $body['pem_serial_number']);
        $this->assertSame('Cash register first floor', $body['name']);
    }

    /**
     * Test: nome vuoto solleva eccezione locale senza chiamare l'API.
     */
    public function testCreateWithEmptyNameThrowsLocally(): void
    {
        $fakeClient = new FakePsr18Client([]);
        CashRegister::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $this->expectException(\InvalidArgumentException::class);
        CashRegister::create('A2F4-000001', '');
    }

    /**
     * Test: pem_serial_number vuoto solleva eccezione locale senza chiamare l'API.
     */
    public function testCreateWithEmptyPemSerialNumberThrowsLocally(): void
    {
        $fakeClient = new FakePsr18Client([]);
        CashRegister::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $this->expectException(\InvalidArgumentException::class);
        CashRegister::create('', 'Cash register first floor');
    }

    /**
     * Test: PEM sconosciuto viene mappato a AcubeNotFoundException.
     */
    public function testCreateMapsNotFoundWhenPemUnknown(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            404,
            ['Content-Type' => 'application/json'],
            json_encode([
                'type' => '/errors/404',
                'title' => 'Not Found',
                'status' => 404,
                'detail' => 'PEM not found',
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);

        CashRegister::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $this->expectException(AcubeNotFoundException::class);
        CashRegister::create('UNKNOWN-000000', 'Cash register first floor');
    }

    /**
     * Test: list() invia page/size/pem_id come query string e idrata la pagina.
     */
    public function testListSendsQueryAndReturnsPage(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode([
                'members' => [[
                    'uuid' => 'f69023bf-ee89-4d66-a7e7-9a65e4f365da',
                    'pem_serial_number' => 'A2F4-000001',
                    'name' => 'Cash register first floor',
                ]],
                'total' => 1,
                'page' => 1,
                'size' => 30,
                'pages' => 1,
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        CashRegister::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $page = CashRegister::list(pemSerialNumber: 'A2F4-000001');

        $this->assertCount(1, $page->members);
        $this->assertSame('A2F4-000001', $page->members[0]->pemSerialNumber);

        $uri = (string) $fakeClient->lastRequest?->getUri();
        $this->assertStringContainsString('/mf1/cash-registers?', $uri);
        $this->assertStringContainsString('pem_id=A2F4-000001', $uri);
    }

    /**
     * Test: get() recupera un cash register tramite UUID.
     */
    public function testGetReturnsCashRegisterByUuid(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode([
                'uuid' => 'f69023bf-ee89-4d66-a7e7-9a65e4f365da',
                'pem_serial_number' => 'A2F4-000001',
                'name' => 'Cash register first floor',
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        CashRegister::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $cashRegister = CashRegister::get('f69023bf-ee89-4d66-a7e7-9a65e4f365da');

        $this->assertSame('A2F4-000001', $cashRegister->pemSerialNumber);
        $this->assertStringEndsWith(
            '/mf1/cash-registers/f69023bf-ee89-4d66-a7e7-9a65e4f365da',
            (string) $fakeClient->lastRequest?->getUri(),
        );
    }

    /**
     * Test: update() invia PATCH con il nuovo nome.
     */
    public function testUpdateSendsPatchWithNewName(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode([
                'uuid' => 'f69023bf-ee89-4d66-a7e7-9a65e4f365da',
                'pem_serial_number' => 'A2F4-000001',
                'name' => 'Cash register renamed',
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        CashRegister::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $cashRegister = CashRegister::update('f69023bf-ee89-4d66-a7e7-9a65e4f365da', 'Cash register renamed');

        $this->assertSame('Cash register renamed', $cashRegister->name);

        $lastRequest = $fakeClient->lastRequest;
        $this->assertSame('PATCH', $lastRequest->getMethod());

        $body = json_decode((string) $lastRequest->getBody(), associative: true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('Cash register renamed', $body['name']);
    }
}
