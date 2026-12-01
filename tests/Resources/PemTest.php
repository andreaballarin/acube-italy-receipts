<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Tests\Resources;

use AndreaBallarin\ACubeItalyReceipts\Client;
use AndreaBallarin\ACubeItalyReceipts\Exceptions\{
    AcubeConflictException,
    AcubeNotFoundException,
    AcubeValidationException,
};
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\Mf2ReportStatus;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\PemDiscardReason;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\PemOfflineReason;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\PEMStatus;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\ReceiptFormat;
use AndreaBallarin\ACubeItalyReceipts\Resources\EmergencyReportCreateInput;
use AndreaBallarin\ACubeItalyReceipts\Resources\InactivityPeriodInput;
use AndreaBallarin\ACubeItalyReceipts\Resources\Pem;
use AndreaBallarin\ACubeItalyReceipts\Resources\PemConfigurationInput;
use AndreaBallarin\ACubeItalyReceipts\Resources\PemOfflineRequest;
use AndreaBallarin\ACubeItalyReceipts\Tests\Support\FakePsr18Client;
use PHPUnit\Framework\TestCase;

/**
 * Test per Pem: creazione, recupero, attivazione, validazione locale, mapping errori.
 */
class PemTest extends TestCase
{
    private const string MERCHANT_UUID = '836b70aa-239b-4c8d-b654-0f5a9a4d133a';

    /**
     * Test: creazione con successo idrata serialNumber e registrationKey, invia il body corretto.
     */
    public function testCreateSuccessReturnsSerialAndRegistrationKey(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            201,
            ['Content-Type' => 'application/json'],
            json_encode([
                'serial_number' => 'A2F4-000001',
                'registration_key' => '527462046048ce9bc72e64d77b975fdafd448825',
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);

        Pem::setClient(new Client(bearerToken: 'supplier-token', httpClient: $fakeClient));

        $pem = Pem::create(self::MERCHANT_UUID);

        $this->assertSame('A2F4-000001', $pem->serialNumber);
        $this->assertSame('527462046048ce9bc72e64d77b975fdafd448825', $pem->registrationKey);

        $lastRequest = $fakeClient->lastRequest;
        $this->assertNotNull($lastRequest);
        $this->assertSame('POST', $lastRequest->getMethod());
        $this->assertStringContainsString('/mf2/pems', (string) $lastRequest->getUri());

        $body = json_decode((string) $lastRequest->getBody(), associative: true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(self::MERCHANT_UUID, $body['merchant_uuid']);
    }

    /**
     * Test: merchant_uuid invalido solleva eccezione locale senza chiamare l'API.
     */
    public function testCreateWithInvalidMerchantUuidThrowsLocally(): void
    {
        $fakeClient = new FakePsr18Client([]);
        Pem::setClient(new Client(bearerToken: 'supplier-token', httpClient: $fakeClient));

        $this->expectException(\InvalidArgumentException::class);
        Pem::create('not-a-uuid');
    }

    /**
     * Test: get() recupera un PEM tramite serial number con rawurlencode corretto.
     */
    public function testGetReturnsPemBySerialNumber(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode([
                'serial_number' => 'A2F4-000001',
                'status' => 'online',
                'address' => [
                    'street_address' => 'Via Roma',
                    'street_number' => '1',
                    'zip_code' => '00100',
                    'city' => 'Roma',
                    'province' => 'RM',
                ],
                'journal_status' => null,
                'registration_key' => '527462046048ce9bc72e64d77b975fdafd448825',
                'meal_vouchers_invoiced_to_issuer' => [
                    'enabled' => true,
                    'last_switched_at' => '2026-10-15T12:00:00',
                    'next_switch_at' => null,
                ],
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);

        Pem::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $pem = Pem::get('A2F4-000001');

        $this->assertSame('A2F4-000001', $pem->serialNumber);
        $this->assertSame(\AndreaBallarin\ACubeItalyReceipts\Resources\Enums\PEMStatus::Online, $pem->status);
        $this->assertSame('527462046048ce9bc72e64d77b975fdafd448825', $pem->registrationKey);
        $this->assertTrue($pem->mealVouchersInvoicedToIssuer?->enabled);
        $this->assertSame('2026-10-15T12:00:00', $pem->mealVouchersInvoicedToIssuer?->lastSwitchedAt);
        $this->assertNull($pem->mealVouchersInvoicedToIssuer?->nextSwitchAt);

        $lastRequest = $fakeClient->lastRequest;
        $this->assertNotNull($lastRequest);
        $this->assertSame('GET', $lastRequest->getMethod());
        $this->assertStringContainsString('/mf1/pems/A2F4-000001', (string) $lastRequest->getUri());
    }

    /**
     * Test: get() con serial number sconosciuto viene mappato a AcubeNotFoundException.
     */
    public function testGetWithUnknownSerialNumberMapsToNotFound(): void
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

        Pem::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $this->expectException(AcubeNotFoundException::class);
        Pem::get('UNKNOWN-000000');
    }

    /**
     * Test: activate() con body vuoto (202) non lancia e usa il path con slash finale.
     */
    public function testActivateWithEmptyResponseBodyReturnsVoid(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(202, [], '');
        $fakeClient = new FakePsr18Client([$response]);

        Pem::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        Pem::activate('A2F4-000001', '527462046048ce9bc72e64d77b975fdafd448825');

        $lastRequest = $fakeClient->lastRequest;
        $this->assertNotNull($lastRequest);
        $this->assertSame('POST', $lastRequest->getMethod());
        $this->assertStringEndsWith('/activation', (string) $lastRequest->getUri());

        $body = json_decode((string) $lastRequest->getBody(), associative: true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('527462046048ce9bc72e64d77b975fdafd448825', $body['registration_key']);
    }

    /**
     * Test: activate() con parametri vuoti solleva eccezione locale senza chiamare l'API.
     */
    public function testActivateWithEmptySerialNumberThrowsLocally(): void
    {
        $fakeClient = new FakePsr18Client([]);
        Pem::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $this->expectException(\InvalidArgumentException::class);
        Pem::activate('', 'some-key');
    }

    /**
     * Test: activate() su un PEM già attivo viene mappato a AcubeConflictException.
     */
    public function testActivateMapsConflictWhenAlreadyActivated(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            409,
            ['Content-Type' => 'application/json'],
            json_encode([
                'type' => '/errors/409',
                'title' => 'Conflict',
                'status' => 409,
                'detail' => 'PEM already activated',
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);

        Pem::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $this->expectException(AcubeConflictException::class);
        Pem::activate('A2F4-000001', '527462046048ce9bc72e64d77b975fdafd448825');
    }

    /**
     * Test: list() invia page/size/status come query string e idrata la pagina.
     */
    public function testListSendsQueryAndReturnsPage(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode([
                'members' => [[
                    'serial_number' => 'A2F4-000001',
                    'status' => 'online',
                    'address' => [
                        'street_address' => 'Via Roma',
                        'street_number' => '12',
                        'zip_code' => '00100',
                        'city' => 'Roma',
                        'province' => 'RM',
                    ],
                    'journal_status' => 'open',
                ]],
                'total' => 1,
                'page' => 1,
                'size' => 30,
                'pages' => 1,
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Pem::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $page = Pem::list(PEMStatus::Online, page: 1, size: 30);

        $this->assertCount(1, $page->members);
        $this->assertSame('A2F4-000001', $page->members[0]->serialNumber);

        $uri = (string) $fakeClient->lastRequest?->getUri();
        $this->assertStringContainsString('/mf1/pems?', $uri);
        $this->assertStringContainsString('status=online', $uri);
    }

    /**
     * Test: telemetry() recupera lo stato di telemetria del PEM.
     */
    public function testTelemetryReturnsFullStatus(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode([
                'pem_id' => 'A2F4-000001',
                'pem_status' => 'online',
                'merchant' => [],
                'supplier' => [],
                'software' => ['name' => 'Acube', 'version' => '1.0.0'],
                'lottery' => [],
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Pem::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $telemetry = Pem::telemetry();

        $this->assertSame('A2F4-000001', $telemetry->pemId);
        $this->assertStringEndsWith('/v1/mf1/pems/telemetry', (string) $fakeClient->lastRequest?->getUri());
    }

    /**
     * Test: close() invia POST al path di chiusura giornaliera.
     */
    public function testCloseSendsPostToClosePath(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(202, [], '');
        $fakeClient = new FakePsr18Client([$response]);
        Pem::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        Pem::close('A2F4-000001');

        $lastRequest = $fakeClient->lastRequest;
        $this->assertSame('POST', $lastRequest->getMethod());
        $this->assertStringEndsWith('/mf1/pems/A2F4-000001/close', (string) $lastRequest->getUri());
    }

    /**
     * Test: communicateInactivityPeriod() invia il body corretto e accetta 202 con body vuoto.
     */
    public function testCommunicateInactivityPeriodSendsBody(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(202, [], '');
        $fakeClient = new FakePsr18Client([$response]);
        Pem::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        Pem::communicateInactivityPeriod(
            'A2F4-000001',
            new InactivityPeriodInput(startAt: '2026-01-15T12:00:00', endAt: '2026-01-25T12:00:00'),
        );

        $lastRequest = $fakeClient->lastRequest;
        $this->assertSame('POST', $lastRequest->getMethod());
        $this->assertStringEndsWith('/mf1/pems/A2F4-000001/inactivity-period', (string) $lastRequest->getUri());

        $body = json_decode((string) $lastRequest->getBody(), associative: true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('2026-01-15T12:00:00', $body['start_at']);
    }

    /**
     * Test: communicateInactivityPeriod() mappa gli errori di validazione 422 in AcubeValidationException.
     */
    public function testCommunicateInactivityPeriodMaps422ToValidationException(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            422,
            ['Content-Type' => 'application/json'],
            json_encode([
                'type' => '/errors/422',
                'title' => 'Unprocessable Content',
                'status' => 422,
                'detail' => 'end_at must be after start_at',
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Pem::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $this->expectException(AcubeValidationException::class);
        Pem::communicateInactivityPeriod(
            'A2F4-000001',
            new InactivityPeriodInput(startAt: '2026-01-25T12:00:00', endAt: '2026-01-15T12:00:00'),
        );
    }

    /**
     * Test: communicateOfflinePeriod() invia il body corretto.
     */
    public function testCommunicateOfflinePeriodSendsBody(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(202, [], '');
        $fakeClient = new FakePsr18Client([$response]);
        Pem::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        Pem::communicateOfflinePeriod(
            'A2F4-000001',
            new PemOfflineRequest(outageStartedAt: '2025-01-01T00:00:00', reason: PemOfflineReason::HardwareProblems),
        );

        $lastRequest = $fakeClient->lastRequest;
        $this->assertSame('POST', $lastRequest->getMethod());
        $this->assertStringEndsWith('/mf1/pems/A2F4-000001/offline-period', (string) $lastRequest->getUri());

        $body = json_decode((string) $lastRequest->getBody(), associative: true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('pem-hardware-problems', $body['reason']);
    }

    /**
     * Test: downloadData() ritorna il body grezzo (ZIP) senza tentare la decodifica JSON.
     */
    public function testDownloadDataReturnsRawBytes(): void
    {
        $zipBytes = "PK\x03\x04fake-zip-content";
        $response = new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/octet-stream'], $zipBytes);
        $fakeClient = new FakePsr18Client([$response]);
        Pem::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $data = Pem::downloadData('A2F4-000001');

        $this->assertSame($zipBytes, $data);
        $this->assertStringEndsWith('/mf1/pems/A2F4-000001/download-data', (string) $fakeClient->lastRequest?->getUri());
    }

    /**
     * Test: summary() recupera la rappresentazione sintetica mf2 di un PEM.
     */
    public function testSummaryReturnsPemBasicOutput(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode([
                'serial_number' => 'A2F4-000001',
                'type' => 'server',
                'status' => 'online',
                'address' => [
                    'street_address' => 'Via Roma',
                    'street_number' => '12',
                    'zip_code' => '00100',
                    'city' => 'Roma',
                    'province' => 'RM',
                ],
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Pem::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $summary = Pem::summary('A2F4-000001');

        $this->assertSame('A2F4-000001', $summary->serialNumber);
        $this->assertSame('server', $summary->type);
        $this->assertStringContainsString('/mf2/pems/A2F4-000001', (string) $fakeClient->lastRequest?->getUri());
    }

    /**
     * Test: listForMerchant() invia page/itemsPerPage e idrata l'array di PEM del merchant.
     */
    public function testListForMerchantSendsQueryAndReturnsPems(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode([[
                'serial_number' => 'A2F4-000001',
                'type' => 'server',
                'status' => 'online',
                'address' => [
                    'street_address' => 'Via Roma',
                    'street_number' => '12',
                    'zip_code' => '00100',
                    'city' => 'Roma',
                    'province' => 'RM',
                ],
            ]], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Pem::setClient(new Client(bearerToken: 'supplier-token', httpClient: $fakeClient));

        $pems = Pem::listForMerchant(self::MERCHANT_UUID, page: 1, itemsPerPage: 30);

        $this->assertCount(1, $pems);
        $this->assertSame('A2F4-000001', $pems[0]->serialNumber);

        $uri = (string) $fakeClient->lastRequest?->getUri();
        $this->assertStringContainsString('/mf2/merchants/' . self::MERCHANT_UUID . '/pems?', $uri);
        $this->assertStringContainsString('itemsPerPage=30', $uri);
    }

    /**
     * Test: configuration() recupera la configurazione di stampa del PEM.
     */
    public function testConfigurationReturnsPemConfigurationOutput(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode([
                'receipt_format' => 'standard',
                'display_cashier_name' => true,
                'display_cash_register_name' => true,
                'receipt_header' => 'Header',
                'footer_text' => 'Footer',
                'meal_vouchers_invoiced_to_issuer' => true,
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Pem::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $configuration = Pem::configuration('A2F4-000001');

        $this->assertSame(ReceiptFormat::Standard, $configuration->receiptFormat);
        $this->assertTrue($configuration->displayCashierName);
        $this->assertTrue($configuration->displayCashRegisterName);
        $this->assertTrue($configuration->mealVouchersInvoicedToIssuer);
        $this->assertStringContainsString(
            '/mf2/pems/A2F4-000001/configuration',
            (string) $fakeClient->lastRequest?->getUri(),
        );
    }

    /**
     * Test: updateConfiguration() invia PUT con il body corretto (senza campo logo).
     */
    public function testUpdateConfigurationSendsPutAndReturnsConfiguration(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            202,
            ['Content-Type' => 'application/json'],
            json_encode([
                'receipt_format' => 'narrow',
                'display_cashier_name' => false,
                'display_cash_register_name' => false,
                'receipt_header' => null,
                'footer_text' => null,
                'meal_vouchers_invoiced_to_issuer' => false,
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Pem::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $configuration = Pem::updateConfiguration(
            'A2F4-000001',
            new PemConfigurationInput(
                receiptFormat: ReceiptFormat::Narrow,
                displayCashierName: false,
                displayCashRegisterName: false,
                mealVouchersInvoicedToIssuer: false,
            ),
        );

        $this->assertSame(ReceiptFormat::Narrow, $configuration->receiptFormat);

        $lastRequest = $fakeClient->lastRequest;
        $this->assertSame('PUT', $lastRequest->getMethod());
        $this->assertStringContainsString('/mf2/pems/A2F4-000001/configuration', (string) $lastRequest->getUri());

        $body = json_decode((string) $lastRequest->getBody(), associative: true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('narrow', $body['receipt_format']);
        $this->assertFalse($body['display_cash_register_name']);
        $this->assertFalse($body['meal_vouchers_invoiced_to_issuer']);
        $this->assertArrayNotHasKey('logo', $body);
    }

    /**
     * Test: configurationLogo() ritorna il body grezzo (PNG) senza tentare la decodifica JSON.
     */
    public function testConfigurationLogoReturnsRawBytes(): void
    {
        $pngBytes = "\x89PNG\r\n\x1a\nfake-png-content";
        $response = new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'image/png'], $pngBytes);
        $fakeClient = new FakePsr18Client([$response]);
        Pem::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $logo = Pem::configurationLogo('A2F4-000001');

        $this->assertSame($pngBytes, $logo);
        $this->assertStringEndsWith(
            '/mf2/pems/A2F4-000001/configuration/logo',
            (string) $fakeClient->lastRequest?->getUri(),
        );
    }

    /**
     * Test: uploadConfigurationLogo() invia PUT con Content-Type image/png e accetta 204.
     */
    public function testUploadConfigurationLogoSendsPngBinary(): void
    {
        $pngBytes = "\x89PNG\r\n\x1a\nfake-png-content";
        $response = new \GuzzleHttp\Psr7\Response(204, [], '');
        $fakeClient = new FakePsr18Client([$response]);
        Pem::setClient(new Client(bearerToken: 'supplier-token', httpClient: $fakeClient));

        Pem::uploadConfigurationLogo('A2F4-000001', $pngBytes);

        $lastRequest = $fakeClient->lastRequest;
        $this->assertNotNull($lastRequest);
        $this->assertSame('PUT', $lastRequest->getMethod());
        $this->assertSame('image/png', $lastRequest->getHeaderLine('Content-Type'));
        $this->assertSame($pngBytes, (string) $lastRequest->getBody());
        $this->assertStringEndsWith('/mf2/pems/A2F4-000001/configuration/logo', (string) $lastRequest->getUri());
    }

    /**
     * Test: deleteConfigurationLogo() invia DELETE e accetta 204.
     */
    public function testDeleteConfigurationLogoSendsDelete(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(204, [], '');
        $fakeClient = new FakePsr18Client([$response]);
        Pem::setClient(new Client(bearerToken: 'supplier-token', httpClient: $fakeClient));

        Pem::deleteConfigurationLogo('A2F4-000001');

        $lastRequest = $fakeClient->lastRequest;
        $this->assertNotNull($lastRequest);
        $this->assertSame('DELETE', $lastRequest->getMethod());
        $this->assertStringEndsWith('/mf2/pems/A2F4-000001/configuration/logo', (string) $lastRequest->getUri());
    }

    /**
     * Test: discard() invia POST con reason (incluso pem-inactivity) e accetta 202 senza body.
     */
    public function testDiscardSendsReasonAndAccepts202EmptyBody(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(202, [], '');
        $fakeClient = new FakePsr18Client([$response]);
        Pem::setClient(new Client(bearerToken: 'supplier-token', httpClient: $fakeClient));

        Pem::discard('A2F4-000001', PemDiscardReason::PemInactivity);

        $lastRequest = $fakeClient->lastRequest;
        $this->assertNotNull($lastRequest);
        $this->assertSame('POST', $lastRequest->getMethod());
        $this->assertStringEndsWith('/mf2/pems/A2F4-000001/discard', (string) $lastRequest->getUri());

        $body = json_decode((string) $lastRequest->getBody(), associative: true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('pem-inactivity', $body['reason']);
    }

    /**
     * Test: listEmergencyReports() invia page/itemsPerPage e idrata l'array di emergency report.
     */
    public function testListEmergencyReportsSendsQueryAndReturnsReports(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode([['id' => 1, 'closed_at' => '2025-01-01T00:00:00']], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Pem::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $reports = Pem::listEmergencyReports('A2F4-000001', page: 1, itemsPerPage: 30);

        $this->assertCount(1, $reports);
        $this->assertSame(1, $reports[0]->id);

        $uri = (string) $fakeClient->lastRequest?->getUri();
        $this->assertStringContainsString('/mf2/pems/A2F4-000001/emergency-reports?', $uri);
    }

    /**
     * Test: getEmergencyReport() recupera un emergency report tramite id.
     */
    public function testGetEmergencyReportReturnsReportById(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode([
                'id' => 42,
                'closed_at' => '2025-01-01T00:00:00',
                'status' => 'ok',
                'completed_at' => '2025-01-01T00:05:00',
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Pem::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $report = Pem::getEmergencyReport('A2F4-000001', '42');

        $this->assertSame(42, $report->id);
        $this->assertSame(Mf2ReportStatus::Ok, $report->status);
        $this->assertSame('2025-01-01T00:05:00', $report->completedAt);
        $this->assertStringEndsWith(
            '/mf2/pems/A2F4-000001/emergency-reports/42',
            (string) $fakeClient->lastRequest?->getUri(),
        );
    }

    /**
     * Test: downloadEmergencyReport() e downloadEmergencyReportResult() ritornano l'XML grezzo.
     */
    public function testDownloadEmergencyReportAndResultReturnXml(): void
    {
        $xml = '<TrasmCorr/>';
        $resultXml = '<EsitoTrasmCorrEM/>';
        $fakeClient = new FakePsr18Client([
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/xml'], $xml),
            new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/xml'], $resultXml),
        ]);
        Pem::setClient(new Client(bearerToken: 'supplier-token', httpClient: $fakeClient));

        $this->assertSame($xml, Pem::downloadEmergencyReport('A2F4-000001', '42'));
        $this->assertStringEndsWith(
            '/mf2/pems/A2F4-000001/emergency-reports/42/download',
            (string) $fakeClient->lastRequest?->getUri(),
        );

        $this->assertSame($resultXml, Pem::downloadEmergencyReportResult('A2F4-000001', '42'));
        $this->assertStringEndsWith(
            '/mf2/pems/A2F4-000001/emergency-reports/42/result',
            (string) $fakeClient->lastRequest?->getUri(),
        );
    }

    /**
     * Test: createEmergencyReport() invia POST con il body corretto e idrata la risposta.
     */
    public function testCreateEmergencyReportSendsPostAndReturnsReport(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            202,
            ['Content-Type' => 'application/json'],
            json_encode(['id' => 7, 'closed_at' => null], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Pem::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $report = Pem::createEmergencyReport(
            'A2F4-000001',
            new EmergencyReportCreateInput(datetime: '2025-01-01T00:00:00'),
        );

        $this->assertSame(7, $report->id);

        $lastRequest = $fakeClient->lastRequest;
        $this->assertSame('POST', $lastRequest->getMethod());
        $this->assertStringEndsWith('/mf2/pems/A2F4-000001/emergency-reports', (string) $lastRequest->getUri());

        $body = json_decode((string) $lastRequest->getBody(), associative: true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('2025-01-01T00:00:00', $body['datetime']);
    }
}
