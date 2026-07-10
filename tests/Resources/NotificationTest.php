<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Tests\Resources;

use AndreaBallarin\ACubeItalyReceipts\Client;
use AndreaBallarin\ACubeItalyReceipts\Resources\Notification;
use AndreaBallarin\ACubeItalyReceipts\Tests\Support\FakePsr18Client;
use PHPUnit\Framework\TestCase;

/**
 * Test per Notification: list() con page/size, hydration del payload opzionale.
 */
class NotificationTest extends TestCase
{
    public function testListSendsPageAndSizeQuery(): void
    {
        $response = new \GuzzleHttp\Psr7\Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode([
                'members' => [[
                    'uuid' => '39f65b28-b1fa-401b-ad58-0addcaef7162',
                    'message' => 'PEM offline',
                    'scope' => 'pem',
                    'type' => 'STATUS_OFFLINE',
                    'code' => 'SYS-W-01',
                    'source' => 'system',
                    'level' => 'warning',
                    'created_at' => '2025-07-22T09:45:22',
                    'payload' => null,
                ]],
                'total' => 1,
                'page' => 2,
                'size' => 10,
                'pages' => 1,
            ], JSON_THROW_ON_ERROR),
        );
        $fakeClient = new FakePsr18Client([$response]);
        Notification::setClient(new Client(bearerToken: 'merchant-token', httpClient: $fakeClient));

        $page = Notification::list(page: 2, size: 10);

        $this->assertCount(1, $page->members);
        $this->assertSame('PEM offline', $page->members[0]->message);

        $uri = (string) $fakeClient->lastRequest?->getUri();
        $this->assertStringContainsString('/mf1/notifications?', $uri);
        $this->assertStringContainsString('page=2', $uri);
        $this->assertStringContainsString('size=10', $uri);
    }
}
