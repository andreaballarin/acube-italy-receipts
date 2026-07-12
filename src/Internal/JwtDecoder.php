<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Internal;

/**
 * Helper statico per decodificare i JWT senza verificarne la firma.
 *
 * Il token arriva già autenticato via TLS dal login endpoint, quindi non serve
 * rivalidarlo qui — estraiamo solo il payload per leggere la scadenza (`exp`).
 *
 * **Nota**: questo decoder non verifica la firma. È sicuro solo perché il token
 * proviene da un'API autenticata tramite mTLS/HTTPS.
 */
final class JwtDecoder
{
    /**
     * Decodifica la scadenza (claim `exp`) da un JWT.
     *
     * @param string $jwt il token JWT da decodificare
     *
     * @return ?int il valore Unix timestamp di `exp`, oppure null se non decodificabile
     */
    public static function decodeExpiration(string $jwt): ?int
    {
        // Split del JWT su `.` — deve avere 3 parti: header.payload.signature
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            return null;
        }

        // Base64url-decode il payload (parte [1])
        $payload = $parts[1];
        // Aggiungi padding se necessario (base64url usa - e _ al posto di + e /)
        $payload = strtr($payload, '-_', '+/');
        $padding = strlen($payload) % 4;
        if ($padding !== 0) {
            $payload .= str_repeat('=', 4 - $padding);
        }

        $decoded = base64_decode($payload, strict: true);
        if ($decoded === false) {
            return null;
        }

        try {
            $json = json_decode($decoded, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        if ($json === null || !is_array($json)) {
            return null;
        }

        $exp = $json['exp'] ?? null;
        if ($exp === null || !is_int($exp)) {
            return null;
        }

        return $exp;
    }
}
