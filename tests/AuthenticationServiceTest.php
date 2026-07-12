<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Tests;

use AndreaBallarin\ACubeItalyReceipts\{AuthenticationService, Environment};
use AndreaBallarin\ACubeItalyReceipts\Exceptions\AcubeAuthenticationException;
use AndreaBallarin\ACubeItalyReceipts\Tests\Support\FakeSimpleCache;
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

    /**
     * Test: loginCached senza cache iniettata si comporta come login().
     */
    public function testLoginCachedWithoutCacheCallsLogin(): void
    {
        $successResponse = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode(['access_token' => 'token-no-cache'], JSON_THROW_ON_ERROR),
        );

        $fakeClient = new Support\FakePsr18Client([$successResponse]);

        $auth = new AuthenticationService(
            environment: Environment::Sandbox,
            httpClient: $fakeClient,
            cache: null, // nessuna cache
        );

        $token = $auth->loginCached(email: 'test@example.com', password: 'secret');

        $this->assertSame('token-no-cache', $token);
    }

    /**
     * Test: loginCached con cache vuota fetcha da rete e cachea il token.
     */
    public function testLoginCachedWithEmptyCacheFetchesAndCaches(): void
    {
        // JWT con exp = 9999999999 (nel futuro)
        // Header: {"alg":"HS256","typ":"JWT"}
        // Payload: {"exp":9999999999,"sub":"test"}
        $tokenWithValidExp = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9' .
                            '.eyJleHAiOjk5OTk5OTk5OTksInN1YiI6InRlc3QifQ' .
                            '.TJVA95OrM7E2cBab30RMHrHDcEfxjoYZgeFONFh7HgQ';

        $successResponse = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode(['access_token' => $tokenWithValidExp], JSON_THROW_ON_ERROR),
        );

        $fakeClient = new Support\FakePsr18Client([$successResponse]);
        $cache = new FakeSimpleCache();

        $auth = new AuthenticationService(
            environment: Environment::Sandbox,
            httpClient: $fakeClient,
            cache: $cache,
            cacheLeewaySeconds: 30,
        );

        $token = $auth->loginCached(email: 'test@example.com', password: 'secret');

        $this->assertSame($tokenWithValidExp, $token);

        // Verifica che il token sia stato cachato
        $cacheKey = 'acube_jwt_' . hash('sha256', Environment::Sandbox->name . '|test@example.com');
        $this->assertSame($tokenWithValidExp, $cache->get($cacheKey));
    }

    /**
     * Test: loginCached con cache già popolata ritorna il token cachato (nessuna rete).
     */
    public function testLoginCachedWithPopulatedCacheReturnsCached(): void
    {
        $cachedToken = 'cached-token-xyz';
        $cache = new FakeSimpleCache();
        $cacheKey = 'acube_jwt_' . hash('sha256', Environment::Sandbox->name . '|test@example.com');
        $cache->set($cacheKey, $cachedToken);

        // FakePsr18Client senza risposte: se la rete venisse chiamata, fallirebbe
        $fakeClient = new Support\FakePsr18Client([]);

        $auth = new AuthenticationService(
            environment: Environment::Sandbox,
            httpClient: $fakeClient,
            cache: $cache,
        );

        $token = $auth->loginCached(email: 'test@example.com', password: 'secret');

        $this->assertSame($cachedToken, $token);
        // Verifica che nessuna richiesta sia stata inviata (nessuna risposta consumata)
        $this->assertSame(0, $fakeClient->remainingResponses());
    }

    /**
     * Test: loginCached con token scaduto (exp nel passato) non cachea il token.
     */
    public function testLoginCachedWithExpiredTokenDoesNotCache(): void
    {
        // JWT con exp = 1 (nel passato lontano)
        $tokenWithExpiredExp = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9' .
                              '.eyJleHAiOjEsInN1YiI6InRlc3QifQ' .
                              '.TJVA95OrM7E2cBab30RMHrHDcEfxjoYZgeFONFh7HgQ';

        $response1 = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode(['access_token' => $tokenWithExpiredExp], JSON_THROW_ON_ERROR),
        );

        // Seconda risposta per la seconda chiamata (dovrebbe fare rete di nuovo)
        $response2 = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode(['access_token' => 'token-second-call'], JSON_THROW_ON_ERROR),
        );

        $fakeClient = new Support\FakePsr18Client([$response1, $response2]);
        $cache = new FakeSimpleCache();

        $auth = new AuthenticationService(
            environment: Environment::Sandbox,
            httpClient: $fakeClient,
            cache: $cache,
            cacheLeewaySeconds: 30,
        );

        // Prima chiamata: fetcha il token scaduto, non lo cachea perché exp è nel passato
        $token1 = $auth->loginCached(email: 'test@example.com', password: 'secret');
        $this->assertSame($tokenWithExpiredExp, $token1);

        // Seconda chiamata: dovrebbe fare rete di nuovo (perché il token scaduto non è in cache)
        $token2 = $auth->loginCached(email: 'test@example.com', password: 'secret');
        $this->assertSame('token-second-call', $token2);

        // Verifica che nessuna risposta sia rimasta nella coda
        $this->assertSame(0, $fakeClient->remainingResponses());
    }

    /**
     * Test: loginCached con email diversa usa una chiave di cache diversa.
     */
    public function testLoginCachedDifferentEmailsDifferentCacheKeys(): void
    {
        $tokenA = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9' .
                 '.eyJleHAiOjk5OTk5OTk5OTksInN1YiI6ImEifQ' .
                 '.TJVA95OrM7E2cBab30RMHrHDcEfxjoYZgeFONFh7HgQ';

        $tokenB = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9' .
                 '.eyJleHAiOjk5OTk5OTk5OTksInN1YiI6ImIifQ' .
                 '.TJVA95OrM7E2cBab30RMHrHDcEfxjoYZgeFONFh7HgQ';

        $response1 = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode(['access_token' => $tokenA], JSON_THROW_ON_ERROR),
        );

        $response2 = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode(['access_token' => $tokenB], JSON_THROW_ON_ERROR),
        );

        $fakeClient = new Support\FakePsr18Client([$response1, $response2]);
        $cache = new FakeSimpleCache();

        $auth = new AuthenticationService(
            environment: Environment::Sandbox,
            httpClient: $fakeClient,
            cache: $cache,
        );

        $token1 = $auth->loginCached(email: 'user1@example.com', password: 'secret');
        $token2 = $auth->loginCached(email: 'user2@example.com', password: 'secret');

        $this->assertSame($tokenA, $token1);
        $this->assertSame($tokenB, $token2);

        // Verifica che entrambi i token siano in cache con chiavi diverse
        $key1 = 'acube_jwt_' . hash('sha256', Environment::Sandbox->name . '|user1@example.com');
        $key2 = 'acube_jwt_' . hash('sha256', Environment::Sandbox->name . '|user2@example.com');

        $this->assertSame($tokenA, $cache->get($key1));
        $this->assertSame($tokenB, $cache->get($key2));
    }
}
