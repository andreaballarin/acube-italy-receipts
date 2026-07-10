<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Tests\Resources;

use AndreaBallarin\ACubeItalyReceipts\Client;
use AndreaBallarin\ACubeItalyReceipts\Exceptions\AcubeNotFoundException;
use AndreaBallarin\ACubeItalyReceipts\Resources\Cashier;
use AndreaBallarin\ACubeItalyReceipts\Resources\CashierCreateInput;
use AndreaBallarin\ACubeItalyReceipts\Resources\Enums\CashierStatus;
use AndreaBallarin\ACubeItalyReceipts\Tests\Support\FakePsr18Client;
use PHPUnit\Framework\TestCase;

/**
 * Test per Cashier: list, create, me, get, disable.
 */
class CashierTest extends TestCase
{
    private const string CASHIER_UUID = '39f65b28-b1fa-401b-ad58-0addcaef7162';
    private const string MERCHANT_UUID = '836b70aa-239b-4c8d-b654-0f5a9a4d133a';

    private function cashierPayload(): array
    {
        return [
            'uuid' => self::CASHIER_UUID,
            'email' => 'cashier@example.com',
            'name' => 'Mario Rossi',
            'status' => 'active',
            'merchant_uuid' => self::MERCHANT_UUID,
            'display_name' => 'Mario',
        ];
    }

    public function testListSendsPageSizeAndStatusQuery(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode([
                'members' => [$this->cashierPayload()],
                'total' => 1,
                'page' => 1,
                'size' => 30,
                'pages' => 1,
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Cashier::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $page = Cashier::list(CashierStatus::Active, page: 2, size: 10);

        $this->assertCount(1, $page->members);
        $this->assertSame(self::CASHIER_UUID, $page->members[0]->uuid);

        $uri = (string) $fakeClient->lastRequest?->getUri();
        $this->assertStringContainsString('/mf1/cashiers?', $uri);
        $this->assertStringContainsString('page=2', $uri);
        $this->assertStringContainsString('size=10', $uri);
        $this->assertStringContainsString('status=active', $uri);
    }

    public function testCreateSendsCorrectPathAndBody(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            201,
            ['Content-Type' => 'application/json'],
            json_encode($this->cashierPayload(), JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Cashier::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $input = new CashierCreateInput(email: 'cashier@example.com', password: 'password123', name: 'Mario Rossi');
        $cashier = Cashier::create($input);

        $this->assertSame(self::CASHIER_UUID, $cashier->uuid);

        $lastRequest = $fakeClient->lastRequest;
        $this->assertNotNull($lastRequest);
        $this->assertSame('POST', $lastRequest->getMethod());
        $this->assertStringEndsWith('/mf1/cashiers', (string) $lastRequest->getUri());

        $body = json_decode((string) $lastRequest->getBody(), associative: true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('cashier@example.com', $body['email']);
    }

    public function testMeReturnsAuthenticatedCashier(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode($this->cashierPayload(), JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Cashier::setClient(new Client(bearerToken: 'cashier-token', httpClient: $fakeClient));

        $cashier = Cashier::me();

        $this->assertSame(self::CASHIER_UUID, $cashier->uuid);
        $this->assertStringEndsWith('/mf1/cashiers/me', (string) $fakeClient->lastRequest?->getUri());
    }

    public function testGetReturnsCashierByUuid(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode($this->cashierPayload(), JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Cashier::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $cashier = Cashier::get(self::CASHIER_UUID);

        $this->assertSame(self::CASHIER_UUID, $cashier->uuid);
        $this->assertStringEndsWith('/mf1/cashiers/' . self::CASHIER_UUID, (string) $fakeClient->lastRequest?->getUri());
    }

    public function testGetWithUnknownUuidMapsToNotFound(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            404,
            ['Content-Type' => 'application/json'],
            json_encode([
                'type' => '/errors/404',
                'title' => 'Not Found',
                'status' => 404,
                'detail' => 'Cashier not found',
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Cashier::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $this->expectException(AcubeNotFoundException::class);
        Cashier::get(self::CASHIER_UUID);
    }

    public function testDisableSendsPutToDisablePath(): void
    {
        $payload = $this->cashierPayload();
        $payload['status'] = 'disabled';
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode($payload, JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Cashier::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $cashier = Cashier::disable(self::CASHIER_UUID);

        $this->assertSame(CashierStatus::Disabled, $cashier->status);

        $lastRequest = $fakeClient->lastRequest;
        $this->assertSame('PUT', $lastRequest->getMethod());
        $this->assertStringEndsWith('/mf1/cashiers/' . self::CASHIER_UUID . '/disable', (string) $lastRequest->getUri());
    }
}
