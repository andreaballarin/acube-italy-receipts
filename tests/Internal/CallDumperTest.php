<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Tests\Internal;

use AndreaBallarin\ACubeItalyReceipts\Internal\CallDumper;
use AndreaBallarin\ACubeItalyReceipts\Tests\Support\FakeStorageDisk;
use PHPUnit\Framework\TestCase;

/**
 * Test per CallDumper: filename, storage locale vs oggetto (Laravel-like), redazione.
 */
class CallDumperTest extends TestCase
{
    /** @var string[] directory temporanee create nei test, pulite in tearDown() */
    private array $tempDirs = [];

    #[\Override]
    protected function tearDown(): void
    {
        foreach ($this->tempDirs as $dir) {
            self::removeDirectory($dir);
        }
        $this->tempDirs = [];
    }

    private function makeTempDir(): string
    {
        $dir = sys_get_temp_dir() . '/acube-calldumper-test-' . bin2hex(random_bytes(6));
        $this->tempDirs[] = $dir;

        return $dir;
    }

    private static function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $items = scandir($dir);
        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $dir . '/' . $item;
            is_dir($path) ? self::removeDirectory($path) : unlink($path);
        }

        rmdir($dir);
    }

    /**
     * Test: buildFilename() include method e path sanitizzato (slash -> trattini).
     */
    public function testBuildFilenameIncludesMethodAndSanitizedPath(): void
    {
        $filename = CallDumper::buildFilename('POST', '/mf1/receipts');

        $this->assertStringContainsString('POST', $filename);
        $this->assertStringContainsString('mf1-receipts', $filename);
        $this->assertStringNotContainsString('/', $filename);
        $this->assertStringEndsWith('.json', $filename);
    }

    /**
     * Test: due chiamate ravvicinate producono filename diversi (univocità sotto carico).
     */
    public function testBuildFilenameIsUniqueAcrossRapidCalls(): void
    {
        $now = new \DateTimeImmutable('2026-07-13T10:15:23.456789+00:00');

        $first = CallDumper::buildFilename('POST', '/mf1/receipts', $now);
        $second = CallDumper::buildFilename('POST', '/mf1/receipts', $now);

        $this->assertNotSame($first, $second);
    }

    /**
     * Test: con uno storage stringa, il costruttore crea directory annidate assenti.
     */
    public function testConstructorCreatesNestedDirectoriesForStringStorage(): void
    {
        $dir = $this->makeTempDir() . '/nested/dumps';

        new CallDumper($dir);

        $this->assertDirectoryExists($dir);
    }

    /**
     * Test: se il path attraversa un file esistente, il costruttore solleva RuntimeException.
     */
    public function testConstructorThrowsWhenPathTraversesAFile(): void
    {
        $base = $this->makeTempDir();
        mkdir($base, 0775, true);
        $filePath = $base . '/not-a-directory';
        file_put_contents($filePath, 'content');

        $this->expectException(\RuntimeException::class);
        new CallDumper($filePath . '/dumps');
    }

    /**
     * Test: con uno storage oggetto senza put(), il costruttore solleva InvalidArgumentException.
     */
    public function testConstructorThrowsWhenObjectHasNoPutMethod(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new CallDumper(new \stdClass());
    }

    /**
     * Test: con uno storage oggetto con put() (Laravel-like), dump() chiama put() invece
     * di scrivere su disco.
     */
    public function testDumpDelegatesToObjectStorage(): void
    {
        $disk = new FakeStorageDisk();
        $dumper = new CallDumper($disk);

        $dumper->dump('POST', '/mf1/receipts', ['ok' => true]);

        $this->assertCount(1, $disk->written);
        $content = array_values($disk->written)[0];
        $this->assertSame(['ok' => true], json_decode($content, associative: true));
    }

    /**
     * Test: con callDumpPath impostato e storage oggetto, il filename passato a put()
     * è prefissato con la sottocartella.
     */
    public function testDumpPrefixesFilenameWithPathForObjectStorage(): void
    {
        $disk = new FakeStorageDisk();
        $dumper = new CallDumper($disk, 'acube-calls');

        $dumper->dump('POST', '/mf1/receipts', ['ok' => true]);

        $writtenPath = array_keys($disk->written)[0];
        $this->assertStringStartsWith('acube-calls/', $writtenPath);
    }

    /**
     * Test: con callDumpPath impostato e storage stringa, la directory effettivamente
     * usata è la combinazione storage/path.
     */
    public function testConstructorCombinesDirectoryAndPathForStringStorage(): void
    {
        $base = $this->makeTempDir();

        new CallDumper($base, 'acube-calls');

        $this->assertDirectoryExists($base . '/acube-calls');
    }

    /**
     * Test: dump() (storage stringa) scrive un file JSON valido, leggibile con json_decode().
     */
    public function testDumpWritesValidJsonToLocalStorage(): void
    {
        $dir = $this->makeTempDir();
        $dumper = new CallDumper($dir);

        $dumper->dump('POST', '/mf1/receipts', ['uuid' => 'abc-123']);

        $files = glob($dir . '/*.json');
        $this->assertNotFalse($files);
        $this->assertCount(1, $files);

        $decoded = json_decode((string) file_get_contents($files[0]), associative: true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(['uuid' => 'abc-123'], $decoded);
    }

    /**
     * Test: redactHeaders() sostituisce Authorization (case-insensitive), lascia intatti gli altri.
     */
    public function testRedactHeadersRedactsAuthorizationCaseInsensitively(): void
    {
        $redacted = CallDumper::redactHeaders([
            'Authorization' => ['Bearer secret-token'],
            'authorization' => ['Bearer another-token'],
            'Accept' => ['application/json'],
        ]);

        $this->assertSame(['***REDACTED***'], $redacted['Authorization']);
        $this->assertSame(['***REDACTED***'], $redacted['authorization']);
        $this->assertSame(['application/json'], $redacted['Accept']);
    }

    /**
     * Test: redactBodyJson() redige password/registration_key a qualunque profondità.
     */
    public function testRedactBodyJsonRedactsSensitiveKeysAtAnyDepth(): void
    {
        $body = json_encode([
            'vat_number' => '12345678901',
            'password' => 'super-secret',
            'nested' => ['registration_key' => 'reg-key-value', 'business_name' => 'Acme'],
        ], JSON_THROW_ON_ERROR);

        $redacted = CallDumper::redactBodyJson($body);
        $decoded = json_decode((string) $redacted, associative: true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('12345678901', $decoded['vat_number']);
        $this->assertSame('***REDACTED***', $decoded['password']);
        $this->assertSame('***REDACTED***', $decoded['nested']['registration_key']);
        $this->assertSame('Acme', $decoded['nested']['business_name']);
    }

    /**
     * Test: redactBodyJson() passa attraverso null e JSON malformato senza sollevare.
     */
    public function testRedactBodyJsonPassesThroughNullAndMalformedJson(): void
    {
        $this->assertNull(CallDumper::redactBodyJson(null));
        $this->assertSame('not json', CallDumper::redactBodyJson('not json'));
    }
}
