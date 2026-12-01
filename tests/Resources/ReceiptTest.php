<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Tests\Resources;

use AndreaBallarin\ACubeItalyReceipts\Client;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\PaymentType;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\ReceiptProofType;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\ReturnPaymentType;
use AndreaBallarin\ACubeItalyReceipts\Resources\PaymentDetail;
use AndreaBallarin\ACubeItalyReceipts\Resources\Receipt;
use AndreaBallarin\ACubeItalyReceipts\Resources\ReceiptDraft;
use AndreaBallarin\ACubeItalyReceipts\Resources\ReceiptItem;
use AndreaBallarin\ACubeItalyReceipts\Resources\ReturnItem;
use AndreaBallarin\ACubeItalyReceipts\Resources\ReturnPaymentDetail;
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

    public function testCreateReceiptWithMealAndOtherVouchersSerializesVoucherCount(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            201,
            ['Content-Type' => 'application/json'],
            json_encode($this->receiptPayload('sale'), JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Receipt::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $draft = new ReceiptDraft(
            items: [new ReceiptItem(quantity: '1.00', description: 'Pranzo', unitPrice: '20.00', vatRateCode: '10.00')],
            paymentDetails: [
                new PaymentDetail(type: PaymentType::Cash, amount: '4.00'),
                new PaymentDetail(type: PaymentType::MealVouchers, amount: '16.00', voucherCount: 2),
            ],
        );

        Receipt::create($draft);

        $body = json_decode((string) $fakeClient->lastRequest?->getBody(), associative: true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('meal_vouchers', $body['payment_details'][1]['type']);
        $this->assertSame(2, $body['payment_details'][1]['voucher_count']);
        $this->assertArrayNotHasKey('ticket_quantity', $body['payment_details'][1]);
    }

    public function testPaymentDetailRequiresVoucherCountForVoucherTypes(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new PaymentDetail(type: PaymentType::MealVouchers, amount: '16.00');
    }

    public function testPaymentDetailRejectsVoucherCountForNonVoucherTypes(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new PaymentDetail(type: PaymentType::Cash, amount: '4.00', voucherCount: 1);
    }

    public function testReturnItemsWithPaymentDetailsSendsRefundSplit(): void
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
            paymentDetails: [
                new ReturnPaymentDetail(type: ReturnPaymentType::Cash, amount: '3.00'),
                new ReturnPaymentDetail(type: ReturnPaymentType::Vouchers, amount: '2.00', voucherCount: 1),
            ],
        );
        Receipt::returnItems($input);

        $body = json_decode((string) $fakeClient->lastRequest?->getBody(), associative: true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(2, $body['payment_details']);
        $this->assertSame('cash', $body['payment_details'][0]['type']);
        $this->assertSame('vouchers', $body['payment_details'][1]['type']);
        $this->assertSame(1, $body['payment_details'][1]['voucher_count']);
    }

    public function testReturnPaymentDetailRequiresVoucherCountForVouchers(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ReturnPaymentDetail(type: ReturnPaymentType::Vouchers, amount: '2.00');
    }

    public function testReturnDataHydratesFullResponse(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode([
                'items' => [
                    [
                        'id' => 1,
                        'type' => 'goods',
                        'quantity' => '2.00',
                        'returned_quantity' => '1.00',
                        'description' => 'Casco di banane',
                        'unit_price' => '5.20',
                        'vat_rate_code' => '4.00',
                        'discount' => '0.40',
                        'surcharge' => '0.10',
                    ],
                ],
                'lottery' => [
                    'lottery_code' => 'CODICE123',
                    'two_dimensional_lottery_code' => null,
                ],
                'summary' => [
                    [
                        'vat' => ['vat_rate' => '4.00', 'total_vat_amount' => '0.20'],
                        'total_taxable_amount' => '4.80',
                        'meal_vouchers_invoiced_to_issuer' => false,
                    ],
                ],
                'payment_details' => [
                    'cash_payment_amount' => '5.00',
                    'electronic_payment_amount' => null,
                    'vouchers' => ['amount' => '8.00', 'count' => 1],
                    'discount_amount' => null,
                    'uncollected_goods_gross_amount' => null,
                    'uncollected_services_gross_amount' => '0.00',
                ],
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Receipt::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $returnData = Receipt::returnData(self::RECEIPT_UUID);

        $this->assertCount(1, $returnData->items);
        $this->assertSame('Casco di banane', $returnData->items[0]->description);
        $this->assertSame('0.10', $returnData->items[0]->surcharge);
        $this->assertSame('CODICE123', $returnData->lottery?->lotteryCode);
        $this->assertCount(1, $returnData->summary);
        $this->assertSame('4.80', $returnData->summary[0]->totalTaxableAmount);
        $this->assertSame('0.20', $returnData->summary[0]->vat?->totalVatAmount);
        $this->assertSame('5.00', $returnData->paymentDetails->cashPaymentAmount);
        $this->assertSame('8.00', $returnData->paymentDetails->vouchers?->amount);
        $this->assertSame(1, $returnData->paymentDetails->vouchers?->count);
        $this->assertStringEndsWith(
            '/mf1/receipts/' . self::RECEIPT_UUID . '/return-data',
            (string) $fakeClient->lastRequest?->getUri(),
        );
    }

    public function testReturnableItemsDelegatesToReturnData(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode([
                'items' => [
                    [
                        'id' => 1,
                        'quantity' => '1.00',
                        'returned_quantity' => '0.00',
                        'description' => 'Test item',
                        'unit_price' => '122.00',
                        'vat_rate_code' => '22.00',
                        'surcharge' => '0.00',
                    ],
                ],
                'lottery' => null,
                'summary' => [],
                'payment_details' => [
                    'uncollected_services_gross_amount' => '0.00',
                ],
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Receipt::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $items = Receipt::returnableItems(self::RECEIPT_UUID);

        $this->assertCount(1, $items);
        $this->assertSame('Test item', $items[0]->description);
        $this->assertStringEndsWith(
            '/mf1/receipts/' . self::RECEIPT_UUID . '/return-data',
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
