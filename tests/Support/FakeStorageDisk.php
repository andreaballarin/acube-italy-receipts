<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Tests\Support;

/**
 * Storage disk-like fake per i test: simula `Illuminate\Contracts\Filesystem\Filesystem::put()`
 * (quello che ritorna Laravel `Storage::disk()`), senza dipendere da illuminate/filesystem.
 */
final class FakeStorageDisk
{
    /** @var array<string, string> path scritto => contenuto */
    public array $written = [];

    private bool $shouldThrow = false;

    public function put(string $path, string $contents): bool
    {
        if ($this->shouldThrow) {
            throw new \RuntimeException('FakeStorageDisk: simulated write failure');
        }

        $this->written[$path] = $contents;

        return true;
    }

    /** Configura il prossimo (e ogni successivo) put() per sollevare, simulando un disco non scrivibile. */
    public function throwOnPut(): void
    {
        $this->shouldThrow = true;
    }
}
