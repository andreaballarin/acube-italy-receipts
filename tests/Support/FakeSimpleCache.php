<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Tests\Support;

use DateInterval;
use Psr\SimpleCache\CacheInterface;

/**
 * Fake PSR-16 SimpleCache per i test.
 * Implementazione minimale in-memory con supporto per TTL e scadenze.
 *
 * Utilizzo:
 * ```php
 * $cache = new FakeSimpleCache();
 * $cache->set('key', 'value', 60); // cachea per 60 secondi
 * assert($cache->get('key') === 'value');
 *
 * sleep(61); // aspetta la scadenza
 * assert($cache->get('key') === null); // token scaduto
 * ```
 */
final class FakeSimpleCache implements CacheInterface
{
    /** @var array<string, array{value: string, expiresAt: ?int}> */
    private array $storage = [];

    public function get(string $key, mixed $default = null): mixed
    {
        $entry = $this->storage[$key] ?? null;
        if ($entry === null) {
            return $default;
        }

        // Se c'è un TTL e il tempo è scaduto, rimuovi e ritorna default
        if ($entry['expiresAt'] !== null && time() >= $entry['expiresAt']) {
            unset($this->storage[$key]);
            return $default;
        }

        return $entry['value'];
    }

    public function set(string $key, mixed $value, DateInterval|int|null $ttl = null): bool
    {
        $expiresAt = null;
        if ($ttl !== null) {
            if ($ttl instanceof DateInterval) {
                $expiresAt = (new \DateTime())->add($ttl)->getTimestamp();
            } else {
                $expiresAt = time() + $ttl;
            }
        }
        $this->storage[$key] = [
            'value' => $value,
            'expiresAt' => $expiresAt,
        ];
        return true;
    }

    public function delete(string $key): bool
    {
        unset($this->storage[$key]);
        return true;
    }

    public function clear(): bool
    {
        $this->storage = [];
        return true;
    }

    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $result = [];
        foreach ($keys as $key) {
            $result[$key] = $this->get($key, $default);
        }
        return $result;
    }

    public function setMultiple(iterable $values, DateInterval|int|null $ttl = null): bool
    {
        foreach ($values as $key => $value) {
            $this->set((string) $key, $value, $ttl);
        }
        return true;
    }

    public function deleteMultiple(iterable $keys): bool
    {
        foreach ($keys as $key) {
            $this->delete((string) $key);
        }
        return true;
    }

    public function has(string $key): bool
    {
        $entry = $this->storage[$key] ?? null;
        if ($entry === null) {
            return false;
        }

        // Se scaduto, ritorna false (e pulisci)
        if ($entry['expiresAt'] !== null && time() >= $entry['expiresAt']) {
            unset($this->storage[$key]);
            return false;
        }

        return true;
    }
}
