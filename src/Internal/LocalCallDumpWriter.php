<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Internal;

/**
 * Writer per il dump delle chiamate HTTP su una cartella locale del filesystem.
 *
 * Espone `put(string $path, string $contents)`, la stessa forma (duck-typed) usata
 * da `Illuminate\Contracts\Filesystem\Filesystem::put()` (Laravel `Storage::disk()`),
 * cosicché {@see CallDumper} tratti in modo identico una cartella locale e uno
 * storage esterno, senza `if`/`instanceof` sparsi nel codice chiamante.
 */
final class LocalCallDumpWriter
{
    /**
     * @param string $directory cartella di destinazione (creata ricorsivamente se assente)
     *
     * @throws \RuntimeException se la directory non esiste e non può essere creata, o non è scrivibile
     */
    public function __construct(private readonly string $directory)
    {
        if (!is_dir($this->directory) && !@mkdir($this->directory, 0775, true) && !is_dir($this->directory)) {
            throw new \RuntimeException("callDumpStorage: impossibile creare la directory '{$this->directory}'");
        }

        if (!is_writable($this->directory)) {
            throw new \RuntimeException("callDumpStorage: la directory '{$this->directory}' non è scrivibile");
        }
    }

    /**
     * Scrive un file nella cartella configurata.
     *
     * @param string $path nome/percorso relativo del file
     * @param string $contents contenuto da scrivere
     *
     * @throws \RuntimeException se la scrittura fallisce
     */
    public function put(string $path, string $contents): void
    {
        $fullPath = rtrim($this->directory, '/\\') . DIRECTORY_SEPARATOR . $path;

        if (@file_put_contents($fullPath, $contents) === false) {
            throw new \RuntimeException("callDumpStorage: impossibile scrivere il file '{$fullPath}'");
        }
    }
}
