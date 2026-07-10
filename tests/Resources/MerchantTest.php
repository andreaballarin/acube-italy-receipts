<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Tests\Resources;

use AndreaBallarin\ACubeItalyReceipts\Client;
use AndreaBallarin\ACubeItalyReceipts\Exceptions\{AcubeConflictException, AcubeNotFoundException, AcubeValidationException};
use AndreaBallarin\ACubeItalyReceipts\Resources\{Merchant, MerchantDraft, MerchantUpdateInput};
use AndreaBallarin\ACubeItalyReceipts\Tests\Support\FakePsr18Client;
use AndreaBallarin\ACubeItalyReceipts\ValueObjects\Address;
use PHPUnit\Framework\TestCase;

/**
 * Test per Merchant/MerchantDraft: creazione, validazione locale, mapping errori.
 */
class MerchantTest extends TestCase
{
    private function makeAddress(): Address
    {
        return new Address(
            streetAddress: 'Via Roma',
            streetNumber: '12',
            zipCode: '00100',
            city: 'Roma',
            province: 'RM',
        );
    }

    private function makeDraft(): MerchantDraft
    {
        return new MerchantDraft(
            vatNumber: '12345678901',
            address: $this->makeAddress(),
            businessName: 'Bar Roma',
            email: 'merchant@example.com',
            password: 'MerchantP4$$w0rd',
        );
    }

    /**
     * Test: creazione con successo idrata e invia il body corretto.
     */
    public function testCreateSuccessReturnsMerchant(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            201,
            ['Content-Type' => 'application/json'],
            json_encode([
                'uuid' => '123e4567-e89b-12d3-a456-426614174000',
                'vat_number' => '12345678901',
                'fiscal_code' => 'XXXXXX00A00X000X',
                'address' => [
                    'street_address' => 'Via Roma',
                    'street_number' => '12',
                    'zip_code' => '00100',
                    'city' => 'Roma',
                    'province' => 'RM',
                ],
                'business_name' => 'Bar Roma',
                'first_name' => 'Mario',
                'last_name' => 'Rossi',
                'email' => 'merchant@example.com',
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);

        Merchant::setClient(new Client(bearerToken: 'supplier-token', httpClient: $fakeClient));

        $merchant = Merchant::create($this->makeDraft());

        $this->assertSame('123e4567-e89b-12d3-a456-426614174000', $merchant->uuid);
        $this->assertSame('XXXXXX00A00X000X', $merchant->fiscalCode);
        $this->assertSame('Mario', $merchant->firstName);

        $lastRequest = $fakeClient->lastRequest;
        $this->assertNotNull($lastRequest);
        $this->assertSame('POST', $lastRequest->getMethod());
        $this->assertStringContainsString('/mf2/merchants', (string) $lastRequest->getUri());

        $body = json_decode((string) $lastRequest->getBody(), associative: true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('12345678901', $body['vat_number']);
        $this->assertSame('Roma', $body['address']['city']);
    }

    /**
     * Test: vat_number duplicata viene mappata a AcubeConflictException (409).
     */
    public function testCreateWithDuplicateVatNumberMapsToConflictException(): void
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
        $fakeClient = new FakePsr18Client([$response]);

        Merchant::setClient(new Client(bearerToken: 'supplier-token', httpClient: $fakeClient));

        $this->expectException(AcubeConflictException::class);
        Merchant::create($this->makeDraft());
    }

    /**
     * Test: vat_number invalida solleva eccezione locale senza chiamare l'API.
     */
    public function testCreateWithInvalidVatNumberThrowsLocally(): void
    {
        $fakeClient = new FakePsr18Client([]);
        Merchant::setClient(new Client(bearerToken: 'supplier-token', httpClient: $fakeClient));

        $this->expectException(\InvalidArgumentException::class);

        new MerchantDraft(
            vatNumber: '123',
            address: $this->makeAddress(),
            businessName: 'Bar Roma',
            email: 'merchant@example.com',
            password: 'MerchantP4$$w0rd',
        );
    }

    /**
     * Test: email invalida solleva eccezione locale senza chiamare l'API.
     */
    public function testCreateWithInvalidEmailThrowsLocally(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('email must be a valid email address');

        new MerchantDraft(
            vatNumber: '12345678901',
            address: $this->makeAddress(),
            businessName: 'Bar Roma',
            email: 'not-an-email',
            password: 'MerchantP4$$w0rd',
        );
    }

    /**
     * Test: password vuota solleva eccezione locale senza chiamare l'API.
     */
    public function testCreateWithEmptyPasswordThrowsLocally(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('password cannot be empty');

        new MerchantDraft(
            vatNumber: '12345678901',
            address: $this->makeAddress(),
            businessName: 'Bar Roma',
            email: 'merchant@example.com',
            password: '',
        );
    }

    /**
     * Test: campo Address vuoto propaga l'eccezione locale di Address.
     */
    public function testCreateWithEmptyAddressFieldThrowsLocally(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Address(
            streetAddress: '',
            streetNumber: '12',
            zipCode: '00100',
            city: 'Roma',
            province: 'RM',
        );
    }

    /**
     * Test: risposta 422 viene mappata a AcubeValidationException.
     */
    public function testCreateMapsValidationErrorTo422(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            422,
            ['Content-Type' => 'application/json'],
            json_encode([
                'type' => '/errors/422',
                'title' => 'Unprocessable Content',
                'status' => 422,
                'detail' => 'Invalid data',
                'violations' => ['vat_number' => 'invalid format'],
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);

        Merchant::setClient(new Client(bearerToken: 'supplier-token', httpClient: $fakeClient));

        $this->expectException(AcubeValidationException::class);
        Merchant::create($this->makeDraft());
    }

    /**
     * Test: list() invia page/itemsPerPage come query string e idrata l'array di merchant.
     */
    public function testListSendsQueryAndReturnsMerchants(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode([[
                'uuid' => '123e4567-e89b-12d3-a456-426614174000',
                'vat_number' => '12345678901',
                'fiscal_code' => null,
                'address' => [
                    'street_address' => 'Via Roma',
                    'street_number' => '12',
                    'zip_code' => '00100',
                    'city' => 'Roma',
                    'province' => 'RM',
                ],
                'business_name' => 'Bar Roma',
                'first_name' => null,
                'last_name' => null,
                'email' => 'merchant@example.com',
            ]], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Merchant::setClient(new Client(bearerToken: 'supplier-token', httpClient: $fakeClient));

        $merchants = Merchant::list(page: 1, itemsPerPage: 30);

        $this->assertCount(1, $merchants);
        $this->assertSame('123e4567-e89b-12d3-a456-426614174000', $merchants[0]->uuid);
        $this->assertNull($merchants[0]->fiscalCode);

        $uri = (string) $fakeClient->lastRequest?->getUri();
        $this->assertStringContainsString('/mf2/merchants?', $uri);
        $this->assertStringContainsString('itemsPerPage=30', $uri);
    }

    /**
     * Test: get() recupera un merchant tramite uuid.
     */
    public function testGetReturnsMerchantByUuid(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode([
                'uuid' => '123e4567-e89b-12d3-a456-426614174000',
                'vat_number' => '12345678901',
                'fiscal_code' => 'XXXXXX00A00X000X',
                'address' => [
                    'street_address' => 'Via Roma',
                    'street_number' => '12',
                    'zip_code' => '00100',
                    'city' => 'Roma',
                    'province' => 'RM',
                ],
                'business_name' => 'Bar Roma',
                'first_name' => null,
                'last_name' => null,
                'email' => 'merchant@example.com',
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Merchant::setClient(new Client(bearerToken: 'supplier-token', httpClient: $fakeClient));

        $merchant = Merchant::get('123e4567-e89b-12d3-a456-426614174000');

        $this->assertSame('Bar Roma', $merchant->businessName);
        $this->assertStringContainsString(
            '/mf2/merchants/123e4567-e89b-12d3-a456-426614174000',
            (string) $fakeClient->lastRequest?->getUri(),
        );
    }

    /**
     * Test: get() con uuid sconosciuto viene mappato a AcubeNotFoundException.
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
                'detail' => 'Merchant not found',
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Merchant::setClient(new Client(bearerToken: 'supplier-token', httpClient: $fakeClient));

        $this->expectException(AcubeNotFoundException::class);
        Merchant::get('123e4567-e89b-12d3-a456-426614174000');
    }

    /**
     * Test: get() con uuid malformato solleva eccezione locale senza chiamare l'API.
     */
    public function testGetWithInvalidUuidThrowsLocally(): void
    {
        $fakeClient = new FakePsr18Client([]);
        Merchant::setClient(new Client(bearerToken: 'supplier-token', httpClient: $fakeClient));

        $this->expectException(\InvalidArgumentException::class);
        Merchant::get('not-a-uuid');
    }

    /**
     * Test: update() invia PUT con il body corretto e idrata il merchant aggiornato.
     */
    public function testUpdateSendsPutAndReturnsMerchant(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode([
                'uuid' => '123e4567-e89b-12d3-a456-426614174000',
                'vat_number' => '12345678901',
                'fiscal_code' => 'XXXXXX00A00X000X',
                'address' => [
                    'street_address' => 'Via Milano',
                    'street_number' => '1',
                    'zip_code' => '20100',
                    'city' => 'Milano',
                    'province' => 'MI',
                ],
                'business_name' => 'Bar Milano',
                'first_name' => null,
                'last_name' => null,
                'email' => 'merchant@example.com',
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Merchant::setClient(new Client(bearerToken: 'supplier-token', httpClient: $fakeClient));

        $merchant = Merchant::update(
            '123e4567-e89b-12d3-a456-426614174000',
            new MerchantUpdateInput(businessName: 'Bar Milano', address: new Address(
                streetAddress: 'Via Milano',
                streetNumber: '1',
                zipCode: '20100',
                city: 'Milano',
                province: 'MI',
            )),
        );

        $this->assertSame('Bar Milano', $merchant->businessName);

        $lastRequest = $fakeClient->lastRequest;
        $this->assertSame('PUT', $lastRequest->getMethod());
        $this->assertStringContainsString(
            '/mf2/merchants/123e4567-e89b-12d3-a456-426614174000',
            (string) $lastRequest->getUri(),
        );

        $body = json_decode((string) $lastRequest->getBody(), associative: true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('Bar Milano', $body['business_name']);
        $this->assertSame('Milano', $body['address']['city']);
    }
}
