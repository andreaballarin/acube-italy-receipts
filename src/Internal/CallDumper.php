<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Internal;

/**
 * Scrive su uno storage (cartella locale o disco esterno) un file JSON per ogni
 * chiamata HTTP fatta ad Acube, per poter diagnosticare a posteriori un'emissione
 * di scontrino fallita (o qualunque altra chiamata).
 *
 * Lo storage può essere:
 * - una **stringa**: trattata come path di una cartella locale;
 * - un **oggetto** con un metodo `put(string $path, string $contents)`: es. un
 *   disco Laravel (`Storage::disk('tmp')`, che implementa
 *   `Illuminate\Contracts\Filesystem\Filesystem::put()`), o qualunque adapter
 *   custom con la stessa firma. Nessuna dipendenza da Laravel viene aggiunta:
 *   la compatibilità è puro duck-typing su `put()`.
 *
 * `$path` (secondo parametro del costruttore) è una sottocartella/prefisso
 * opzionale, applicato sia al path locale sia allo storage esterno — utile per
 * isolare i dump in una sottocartella dedicata di un disco condiviso
 * (es. `Storage::disk('tmp')` + `path: 'acube-calls'`).
 *
 * **Sicurezza**: il chiamante ({@see \AndreaBallarin\ACubeItalyReceipts\Client})
 * deve redigere header/campi sensibili (token Bearer, password, registration_key)
 * tramite {@see self::redactHeaders()}/{@see self::redactBodyJson()} PRIMA di
 * passare il record a {@see self::dump()} — questa classe si limita a serializzare
 * e scrivere quanto le viene fornito.
 */
final class CallDumper
{
    private const string REDACTED_PLACEHOLDER = '***REDACTED***';

    private readonly object $writer;
    private string $pathPrefix;

    /**
     * @param string|object $storage path di una cartella locale, oppure oggetto con `put(string, string)`
     * @param ?string $path sottocartella/prefisso opzionale
     *
     * @throws \RuntimeException se lo storage è una cartella locale non creabile/scrivibile
     * @throws \InvalidArgumentException se lo storage è un oggetto senza metodo `put()`
     */
    public function __construct(string|object $storage, ?string $path = null)
    {
        $this->pathPrefix = $path !== null ? trim($path, '/\\') : '';

        if (is_string($storage)) {
            $directory = $this->pathPrefix !== ''
                ? rtrim($storage, '/\\') . DIRECTORY_SEPARATOR . $this->pathPrefix
                : $storage;

            $this->writer = new LocalCallDumpWriter($directory);
            // Il prefisso è già stato assorbito nella directory: non va riapplicato al filename.
            $this->pathPrefix = '';

            return;
        }

        if (!method_exists($storage, 'put')) {
            throw new \InvalidArgumentException(
                'callDumpStorage: un oggetto deve esporre un metodo put(string $path, string $contents) '
                . '(es. un disco Laravel Storage::disk()).',
            );
        }

        $this->writer = $storage;
    }

    /**
     * Serializza il record e lo scrive tramite lo storage configurato.
     *
     * @param array<string, mixed> $record
     *
     * @throws \RuntimeException se la serializzazione o la scrittura falliscono
     */
    public function dump(string $method, string $path, array $record): void
    {
        $filename = self::buildFilename($method, $path);
        $target = $this->pathPrefix !== '' ? $this->pathPrefix . '/' . $filename : $filename;

        $json = json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            throw new \RuntimeException('callDumpStorage: impossibile serializzare il record in JSON');
        }

        $this->writer->put($target, $json);
    }

    /**
     * Costruisce un nome file ordinabile cronologicamente e univoco.
     *
     * @param ?\DateTimeImmutable $now iniettabile per i test; default `now()` UTC
     */
    public static function buildFilename(string $method, string $path, ?\DateTimeImmutable $now = null): string
    {
        $now ??= new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $timestamp = $now->format('Ymd\THis.u');
        $random = bin2hex(random_bytes(4));

        return sprintf('%s_%s_%s_%s.json', $timestamp, strtoupper($method), self::sanitizePath($path), $random);
    }

    /**
     * Redige (case-insensitive) l'header Authorization, per non scrivere mai il Bearer token su disco.
     *
     * @param array<string, array<int, string>> $headers
     *
     * @return array<string, array<int, string>>
     */
    public static function redactHeaders(array $headers): array
    {
        $redacted = [];
        foreach ($headers as $name => $values) {
            $redacted[$name] = strcasecmp($name, 'Authorization') === 0
                ? [self::REDACTED_PLACEHOLDER]
                : $values;
        }

        return $redacted;
    }

    /**
     * Redige ricorsivamente le chiavi sensibili (es. password, registration_key) in un body JSON,
     * prima che venga scritto su disco. Se il body non è JSON valido, lo ritorna invariato.
     *
     * @param string[] $sensitiveKeys
     */
    public static function redactBodyJson(?string $jsonBody, array $sensitiveKeys = ['password', 'registration_key']): ?string
    {
        if ($jsonBody === null || $jsonBody === '') {
            return $jsonBody;
        }

        try {
            $decoded = json_decode($jsonBody, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $jsonBody;
        }

        if (!is_array($decoded)) {
            return $jsonBody;
        }

        $redacted = self::redactArray($decoded, $sensitiveKeys);
        $encoded = json_encode($redacted, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return $encoded !== false ? $encoded : $jsonBody;
    }

    /**
     * @param array<array-key, mixed> $data
     * @param string[] $sensitiveKeys
     *
     * @return array<array-key, mixed>
     */
    private static function redactArray(array $data, array $sensitiveKeys): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && in_array($key, $sensitiveKeys, true)) {
                $data[$key] = self::REDACTED_PLACEHOLDER;
            } elseif (is_array($value)) {
                $data[$key] = self::redactArray($value, $sensitiveKeys);
            }
        }

        return $data;
    }

    /**
     * Trasforma un path API (es. "/mf1/receipts") in un frammento sicuro per filename,
     * su Windows e Linux (rimuove sia `/` che `\`).
     */
    private static function sanitizePath(string $path): string
    {
        $sanitized = preg_replace('/[^A-Za-z0-9_-]+/', '-', $path) ?? '';
        $sanitized = trim($sanitized, '-');

        if ($sanitized === '') {
            return 'root';
        }

        return substr($sanitized, 0, 100);
    }
}
