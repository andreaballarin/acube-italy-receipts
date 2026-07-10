<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Tests\Resources;

use AndreaBallarin\ACubeItalyReceipts\Client;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\ReceiptProofType;
use AndreaBallarin\ACubeItalyReceipts\Resources\Receipt;
use AndreaBallarin\ACubeItalyReceipts\Resources\ReceiptItem;
use AndreaBallarin\ACubeItalyReceipts\Resources\ReturnItem;
use AndreaBallarin\ACubeItalyReceipts\Resources\ReturnViaDifferentDeviceInput;
use AndreaBallarin\ACubeItalyReceipts\Resources\ReturnViaProofInput;
use AndreaBallarin\ACubeItalyReceipts\Resources\ReturnViaSamePemInput;
use AndreaBallarin\ACubeItalyReceipts\Resources\VoidViaDifferentDeviceInput;
use AndreaBallarin\ACubeItalyReceipts\Resources\VoidWithProofInput;
use AndreaBallarin\ACubeItalyReceipts\Tests\Support\FakePsr18Client;
use PHPUnit\Framework\TestCase;

/**
 * Test per Receipt: void/return per dispositivo diverso o prova d'acquisto, righe rendibili,
 * download PDF, elenco scontrini di un PEM.
 */
class ReceiptTest extends TestCase
{
    private const string RECEIPT_UUID = '39f65b28-b1fa-401b-ad58-0addcaef7162';

    private function receiptPayload(string $type = 'sale'): array
    {
        return [
            'uuid' => self::RECEIPT_UUID,
            'type' => $type,
            'document_number' => '0001-0001',
            'document_datetime' => '2025-07-22T09:45:22',
            'is_voidable' => true,
            'is_returnable' => true,
            'status' => 'sent',
            'total_amount' => '122',
            'parent_receipt_uuid' => null,
            'pdf_url' => null,
        ];
    }

    public function testVoidViaDifferentDeviceSendsBodyAndReturnsVoidReceipt(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode($this->receiptPayload('void'), JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Receipt::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $input = new VoidViaDifferentDeviceInput(
            deviceId: 'RT001',
            items: [new ReceiptItem(quantity: '1.00', description: 'Test item', unitPrice: '122.00', vatRateCode: '22.00')],
            documentNumber: '0001-0001',
            documentDatetime: '2025-07-22T09:45:22',
        );
        $receipt = Receipt::voidViaDifferentDevice($input);

        $this->assertSame(self::RECEIPT_UUID, $receipt->uuid);

        $lastRequest = $fakeClient->lastRequest;
        $this->assertSame('POST', $lastRequest->getMethod());
        $this->assertStringEndsWith('/mf1/receipts/void-via-different-device', (string) $lastRequest->getUri());

        $body = json_decode((string) $lastRequest->getBody(), associative: true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('RT001', $body['device_id']);
    }

    public function testVoidWithProofSendsBodyAndReturnsVoidReceipt(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode($this->receiptPayload('void'), JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Receipt::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $input = new VoidWithProofInput(
            items: [new ReceiptItem(quantity: '1.00', description: 'Test item', unitPrice: '122.00', vatRateCode: '22.00')],
            proof: ReceiptProofType::POS,
            documentDatetime: '2025-07-22T09:45:22',
        );
        $receipt = Receipt::voidWithProof($input);

        $this->assertSame(self::RECEIPT_UUID, $receipt->uuid);
        $this->assertStringEndsWith('/mf1/receipts/void-with-proof', (string) $fakeClient->lastRequest?->getUri());
    }

    public function testReturnItemsSendsBodyAndReturnsRefundReceipt(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            201,
            ['Content-Type' => 'application/json'],
            json_encode($this->receiptPayload('return'), JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Receipt::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $input = new ReturnViaSamePemInput(
            items: [new ReturnItem(id: 1, quantity: '1.00')],
            documentNumber: '0001-0001',
        );
        $receipt = Receipt::returnItems($input);

        $this->assertSame(self::RECEIPT_UUID, $receipt->uuid);
        $this->assertStringEndsWith('/mf1/receipts/return', (string) $fakeClient->lastRequest?->getUri());
    }

    public function testReturnViaDifferentDeviceSendsBody(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            201,
            ['Content-Type' => 'application/json'],
            json_encode($this->receiptPayload('return'), JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Receipt::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $input = new ReturnViaDifferentDeviceInput(
            deviceId: 'RT001',
            items: [new ReceiptItem(quantity: '1.00', description: 'Test item', unitPrice: '122.00', vatRateCode: '22.00')],
            documentNumber: '0001-0001',
            documentDatetime: '2025-07-22T09:45:22',
        );
        $receipt = Receipt::returnViaDifferentDevice($input);

        $this->assertSame(self::RECEIPT_UUID, $receipt->uuid);
        $this->assertStringEndsWith(
            '/mf1/receipts/return-via-different-device',
            (string) $fakeClient->lastRequest?->getUri(),
        );
    }

    public function testReturnWithProofSendsBody(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            201,
            ['Content-Type' => 'application/json'],
            json_encode($this->receiptPayload('return'), JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Receipt::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $input = new ReturnViaProofInput(
            items: [new ReceiptItem(quantity: '1.00', description: 'Test item', unitPrice: '122.00', vatRateCode: '22.00')],
            proof: ReceiptProofType::VR,
            documentDatetime: '2025-07-22T09:45:22',
        );
        $receipt = Receipt::returnWithProof($input);

        $this->assertSame(self::RECEIPT_UUID, $receipt->uuid);
        $this->assertStringEndsWith('/mf1/receipts/return-with-proof', (string) $fakeClient->lastRequest?->getUri());
    }

    public function testReturnableItemsReturnsArrayOfItems(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode([
                [
                    'id' => 1,
                    'quantity' => '1.00',
                    'returned_quantity' => '0.00',
                    'description' => 'Test item',
                    'unit_price' => '122.00',
                    'vat_rate_code' => '22.00',
                ],
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Receipt::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $items = Receipt::returnableItems(self::RECEIPT_UUID);

        $this->assertCount(1, $items);
        $this->assertSame('Test item', $items[0]->description);
        $this->assertStringEndsWith(
            '/mf1/receipts/' . self::RECEIPT_UUID . '/returnable-items',
            (string) $fakeClient->lastRequest?->getUri(),
        );
    }

    public function testDownloadPdfReturnsRawBytes(): void
    {
        $pdfBytes = '%PDF-1.4 fake pdf content';
        $response = new \GuzzleHttp\Psr7\Response(200, ['Content-Type' => 'application/pdf'], $pdfBytes);
        $fakeClient = new FakePsr18Client([$response]);
        Receipt::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $pdf = Receipt::downloadPdf(self::RECEIPT_UUID);

        $this->assertSame($pdfBytes, $pdf);
        $this->assertStringEndsWith('/mf1/receipts/' . self::RECEIPT_UUID . '/pdf', (string) $fakeClient->lastRequest?->getUri());
    }

    public function testListForPemSendsDefaultQueryAndReturnsPage(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode([
                'members' => [$this->receiptPayload()],
                'total' => 1,
                'page' => 1,
                'size' => 30,
                'pages' => 1,
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Receipt::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $page = Receipt::listForPem('A2F4-000001');

        $this->assertCount(1, $page->members);
        $this->assertSame(self::RECEIPT_UUID, $page->members[0]->uuid);

        $uri = (string) $fakeClient->lastRequest?->getUri();
        $this->assertStringContainsString('/mf1/pems/A2F4-000001/receipts?', $uri);
        $this->assertStringContainsString('status=sent', $uri);
        $this->assertStringContainsString('order%5Bdocument_number%5D=desc', $uri);
    }

    public function testListForPemWithInvalidOrderThrowsLocally(): void
    {
        $fakeClient = new FakePsr18Client([]);
        Receipt::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $this->expectException(\InvalidArgumentException::class);
        Receipt::listForPem('A2F4-000001', order: 'sideways');
    }
}
