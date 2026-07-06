<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts;

/**
 * Classe base per tutti i modelli dati dell'SDK.
 * Fornisce serializzazione JSON e hydration da array.
 */
abstract readonly class Model implements \JsonSerializable
{
    /**
     * Costruisce un'istanza della classe da un array (tipicamente decodificato da JSON).
     * Gestisce la conversione snake_case (wire format) -> camelCase (proprietà PHP).
     *
     * @param array<string, mixed> $data l'array da cui idratare
     *
     * @return static l'istanza idratata
     */
    abstract public static function fromArray(array $data): static;

    /**
     * Ritorna un array con i dati della classe, pronto per la serializzazione JSON.
     * Converte camelCase (proprietà PHP) -> snake_case (wire format).
     *
     * @return array<string, mixed>
     */
    abstract public function toArray(): array;

    /**
     * Implementa JsonSerializable delegando a toArray().
     * Permette di usare json_encode() direttamente sull'istanza.
     *
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
