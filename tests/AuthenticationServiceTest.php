<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Tests;

use AndreaBallarin\ACubeItalyReceipts\{AuthenticationService, Environment};
use AndreaBallarin\ACubeItalyReceipts\Exceptions\AcubeAuthenticationException;
use PHPUnit\Framework\TestCase;

/**
 * Test per AuthenticationService.
 *
 * Nota: questi test usano un FakePsr18Client per mockare le risposte.
 * In un vero ambiente di test, potremmo usare il sandbox reale di Acube,
 * ma per unit test veloce usiamo il fake.
 */
class AuthenticationServiceTest extends TestCase
{
    /**
     * Test: login con credenziali valide ritorna un token JWT.
     */
    public function testLoginSuccessReturnsToken(): void
    {
        // Prepara il fake client con una risposta di successo
        $successResponse = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode(['access_token' => 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...'], JSON_THROW_ON_ERROR),
        );

        $fakeClient = new Support\FakePsr18Client([$successResponse]);

        $auth = new AuthenticationService(
            environment: Environment::Sandbox,
            httpClient: $fakeClient,
        );

        $token = $auth->login(email: 'test@example.com', password: 'secret');

        // Verifica che il token sia stato estratto correttamente
        $this->assertStringStartsWith('eyJhbGciOi', $token);
        $this->assertIsString($token);
    }

    /**
     * Test: login con credenziali invalide solleva AcubeAuthenticationException (401).
     */
    public function testLoginWithInvalidCredentialsThrows(): void
    {
        $errorResponse = new \GuzzleHttp\Psr7\Response(
            401,
            ['Content-Type' => 'application/json'],
            json_encode([
                'type' => '/errors/401',
                'title' => 'Unauthorized',
                'status' => 401,
                'detail' => 'Invalid email or password',
            ], JSON_THROW_ON_ERROR),
        );

        $fakeClient = new Support\FakePsr18Client([$errorResponse]);

        $auth = new AuthenticationService(
            environment: Environment::Sandbox,
            httpClient: $fakeClient,
        );

        $this->expectException(AcubeAuthenticationException::class);
        $auth->login(email: 'wrong@example.com', password: 'wrong');
    }

    /**
     * Test: login con email vuota solleva InvalidArgumentException locale.
     */
    public function testLoginWithEmptyEmailThrows(): void
    {
        $auth = new AuthenticationService();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('email must be a valid email address');

        $auth->login(email: '', password: 'secret');
    }

    /**
     * Test: login con password vuota solleva InvalidArgumentException locale.
     */
    public function testLoginWithEmptyPasswordThrows(): void
    {
        $auth = new AuthenticationService();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('password cannot be empty');

        $auth->login(email: 'test@example.com', password: '');
    }

    /**
     * Test: login con email malformata solleva InvalidArgumentException locale.
     */
    public function testLoginWithInvalidEmailThrows(): void
    {
        $auth = new AuthenticationService();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('email must be a valid email address');

        $auth->login(email: 'not-an-email', password: 'secret');
    }

    /**
     * Test: AuthenticationService usa il base URI corretto per l'ambiente.
     */
    public function testEnvironmentDeterminatesBaseUri(): void
    {
        $sandboxResponse = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode(['access_token' => 'token123'], JSON_THROW_ON_ERROR),
        );

        $fakeClient = new Support\FakePsr18Client([$sandboxResponse]);

        $auth = new AuthenticationService(
            environment: Environment::Sandbox,
            httpClient: $fakeClient,
        );

        $auth->login(email: 'test@example.com', password: 'secret');

        // Verifica che la richiesta sia stata inviata al path corretto
        $lastRequest = $fakeClient->lastRequest;
        $this->assertNotNull($lastRequest);
        $this->assertStringContainsString('common-sandbox.api.acubeapi.com', (string) $lastRequest->getUri());
        $this->assertStringContainsString('/login', (string) $lastRequest->getUri());
    }
}
