<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Tests\Resources;

use AndreaBallarin\ACubeItalyReceipts\{Client, Environment};
use AndreaBallarin\ACubeItalyReceipts\Exceptions\{AcubeNotFoundException, AcubeServiceUnavailableException};
use AndreaBallarin\ACubeItalyReceipts\Resources\ReceiptDetails;
use AndreaBallarin\ACubeItalyReceipts\Tests\Support\FakePsr18Client;
use PHPUnit\Framework\TestCase;

/**
 * Test per ReceiptDetails: recupero dettaglio fiscale completo, porta 444 con mTLS, mapping errori.
 */
class ReceiptDetailsTest extends TestCase
{
    private const string RECEIPT_UUID = '39f65b28-b1fa-401b-ad58-0addcaef7162';

    /**
     * Test: get() con successo idrata tutti i campi e le righe (una senza surcharge,
     * per verificare che ReceiptItem applichi il default).
     */
    public function testGetSuccessReturnsFullBreakdownWithItems(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode([
                'uuid' => self::RECEIPT_UUID,
                'type' => 'sale',
                'total_amount' => '244',
                'document_number' => '0001-0001',
                'document_datetime' => '2025-07-22T09:45:22',
                'parent_receipt_uuid' => null,
                'is_voidable' => true,
                'is_returnable' => true,
                'pdf_url' => 'https://ereceipts-it-sandbox.acubeapi.com/mf1/receipts/' . self::RECEIPT_UUID . '/pdf',
                'total_taxable_amount' => '200',
                'total_uncollected_amount' => '0',
                'total_vat_amount' => '44',
                'total_discount' => '0',
                'items' => [
                    [
                        'type' => 'goods',
                        'quantity' => '1.00',
                        'description' => 'Test item',
                        'unit_price' => '100',
                        'vat_rate_code' => '22',
                        'simplified_vat_allocation' => false,
                        'discount' => '0',
                        'prepaid_or_voucher' => false,
                        'complimentary' => false,
                    ],
                ],
                'customer_lottery_code' => null,
                'cashier_uuid' => null,
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);

        ReceiptDetails::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $details = ReceiptDetails::get(self::RECEIPT_UUID);

        $this->assertSame(self::RECEIPT_UUID, $details->uuid);
        $this->assertSame('200', $details->totalTaxableAmount);
        $this->assertSame('44', $details->totalVatAmount);
        $this->assertCount(1, $details->items);
        $this->assertSame('Test item', $details->items[0]->description);
        $this->assertSame('0', $details->items[0]->surcharge);

        $lastRequest = $fakeClient->lastRequest;
        $this->assertNotNull($lastRequest);
        $this->assertSame('GET', $lastRequest->getMethod());
        $this->assertStringEndsWith('/mf1/receipts/' . self::RECEIPT_UUID . '/details', (string) $lastRequest->getUri());
    }

    /**
     * Test: quando il Client ha mTLS configurato, la richiesta usa la porta 444.
     */
    public function testGetUsesPort444WhenClientHasMtlsConfigured(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode([
                'uuid' => self::RECEIPT_UUID,
                'type' => 'sale',
                'total_amount' => '244',
                'document_number' => '0001-0001',
                'document_datetime' => '2025-07-22T09:45:22',
                'parent_receipt_uuid' => null,
                'is_voidable' => true,
                'is_returnable' => true,
                'pdf_url' => null,
                'total_taxable_amount' => '200',
                'total_uncollected_amount' => '0',
                'total_vat_amount' => '44',
                'total_discount' => '0',
                'items' => [],
                'customer_lottery_code' => null,
                'cashier_uuid' => null,
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);

        ReceiptDetails::setClient(new Client(
            bearerToken: 'merchant-token',
            environment: Environment::Sandbox,
            mtlsCertPath: '/path/to/cert.pem',
            mtlsKeyPath: '/path/to/key.pem',
            httpClient: $fakeClient,
        ));

        ReceiptDetails::get(self::RECEIPT_UUID);

        $uri = (string) $fakeClient->lastRequest?->getUri();
        $this->assertStringContainsString(':444', $uri);
    }

    /**
     * Test: UUID invalido solleva eccezione locale senza chiamare l'API.
     */
    public function testGetWithInvalidUuidThrowsLocally(): void
    {
        $fakeClient = new FakePsr18Client([]);
        ReceiptDetails::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $this->expectException(\InvalidArgumentException::class);
        ReceiptDetails::get('not-a-uuid');
    }

    /**
     * Test: UUID sconosciuto viene mappato a AcubeNotFoundException.
     */
    public function testGetWithUnknownUuidMapsToNotFound(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            404,
            ['Content-Type' => 'application/json'],
            json_encode([
                'type' => '/errors/404',
                'title' => 'Not Found',
                'status' => 404,
                'detail' => 'Receipt not found',
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);

        ReceiptDetails::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $this->expectException(AcubeNotFoundException::class);
        ReceiptDetails::get(self::RECEIPT_UUID);
    }

    /**
     * Test: 503 viene mappato a AcubeServiceUnavailableException con Retry-After.
     */
    public function testGetMapsServiceUnavailableWithRetryAfter(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            503,
            ['Content-Type' => 'application/json', 'Retry-After' => '15'],
            json_encode([
                'type' => '/errors/503',
                'title' => 'Service Unavailable',
                'status' => 503,
                'detail' => 'Try again later',
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);

        ReceiptDetails::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        try {
            ReceiptDetails::get(self::RECEIPT_UUID);
            $this->fail('Expected AcubeServiceUnavailableException to be thrown');
        } catch (AcubeServiceUnavailableException $e) {
            $this->assertSame(15, $e->retryAfterSeconds);
        }
    }
}
