<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Internal;

/**
 * Rappresenta un importo o una quantità come stringa per preservare la precisione.
 * Acube richiede importi in formato stringa con un numero specifico di decimali per campo.
 */
final class DecimalAmount
{
    /**
     * Valida un importo secondo le regole di Acube.
     *
     * @param string $value il valore da validare (es. "1.20", "0.00", "10.50")
     * @param string $fieldName nome del campo, per messaggi di errore descrittivi
     * @param int $minDecimals numero minimo di decimali richiesti (es. 2 per "1.00")
     * @param int $maxDecimals numero massimo di decimali permessi (es. 2 per "1.00")
     * @param bool $allowNegative se true, permette valori negativi (stornos/sconti); default false
     *
     * @throws \InvalidArgumentException se il valore non è un importo valido
     */
    public static function assertValid(
        string $value,
        string $fieldName,
        int $minDecimals = 2,
        int $maxDecimals = 2,
        bool $allowNegative = false,
    ): void {
        if ($value === '') {
            throw new \InvalidArgumentException("{$fieldName}: value cannot be empty");
        }

        $sign = '';
        $testValue = $value;
        if (str_starts_with($value, '-')) {
            if (!$allowNegative) {
                throw new \InvalidArgumentException("{$fieldName}: negative values not allowed");
            }
            $sign = '-';
            $testValue = substr($value, 1);
        }

        // Regex: opzionalmente uno o più digit, poi un punto, poi esattamente min-max digit
        $pattern = sprintf(
            '/^(?!\.)\d{1,}\.?\d{%d,%d}$/',
            $minDecimals,
            $maxDecimals,
        );

        if (!preg_match($pattern, $testValue)) {
            throw new \InvalidArgumentException(
                "{$fieldName}: must be a decimal number with {$minDecimals} to {$maxDecimals} decimal places, got '{$value}'",
            );
        }

        // Verifica che non sia una notazione scientifica serializzata
        if (str_contains($testValue, 'e') || str_contains($testValue, 'E')) {
            throw new \InvalidArgumentException(
                "{$fieldName}: scientific notation not allowed, got '{$value}'",
            );
        }
    }

    /**
     * Normalizza un importo garantendo il numero esatto di decimali.
     * Es: normalizeToDecimals('1.5', 2) ritorna '1.50'
     *      normalizeToDecimals('1.501', 2) lancia eccezione (troppi decimali)
     *
     * @param string $value l'importo da normalizzare
     * @param int $decimals numero di decimali desiderati
     *
     * @throws \InvalidArgumentException se il valore ha più decimali di quelli permessi
     *
     * @return string l'importo normalizzato
     */
    public static function normalizeToDecimals(string $value, int $decimals): string
    {
        self::assertValid($value, 'value', $decimals, $decimals, allowNegative: true);

        if (!str_contains($value, '.')) {
            return $value . str_repeat('0', $decimals + 1); // "1" -> "1.00" se decimals=2
        }

        [$integer, $decimal] = explode('.', $value, 2);
        $decimal = str_pad($decimal, $decimals, '0', STR_PAD_RIGHT);

        return $integer . '.' . substr($decimal, 0, $decimals);
    }

    /**
     * Somma due importi preservando la precisione (es. per calcoli di totali).
     * Ritorna una stringa con 2 decimali per default (standard Acube).
     *
     * @param string $a primo importo
     * @param string $b secondo importo
     * @param int $resultDecimals decimali nel risultato (default 2)
     *
     * @throws \InvalidArgumentException se i valori non sono importi validi
     *
     * @return string la somma come stringa
     */
    public static function add(
        string $a,
        string $b,
        int $resultDecimals = 2,
    ): string {
        self::assertValid($a, 'a', 2, 8, allowNegative: true);
        self::assertValid($b, 'b', 2, 8, allowNegative: true);

        // Se BCMath non è disponibile, fallback a float (non ideale, ma funziona per piccoli importi)
        if (!extension_loaded('bcmath')) {
            $sum = (float) $a + (float) $b;
            return number_format($sum, $resultDecimals, '.', '');
        }

        $scale = max($resultDecimals + 2, 10); // extra precisione per evitare arrotondamenti
        $sum = bcadd($a, $b, $scale);
        // Tronca a resultDecimals
        return substr($sum, 0, strrpos($sum, '.') + $resultDecimals + 1);
    }
}
