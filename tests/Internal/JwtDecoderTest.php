<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Tests\Internal;

use AndreaBallarin\ACubeItalyReceipts\Internal\JwtDecoder;
use PHPUnit\Framework\TestCase;

/**
 * Test per JwtDecoder.
 */
class JwtDecoderTest extends TestCase
{
    /**
     * Test: JWT valido con `exp` noto ritorna il valore corretto.
     */
    public function testDecodeExpirationWithValidJwt(): void
    {
        // JWT con `exp` = 1234567890 (14 Feb 2009)
        // Header: {"alg":"HS256","typ":"JWT"}
        // Payload: {"exp":1234567890,"sub":"test"}
        // (Non importa che la firma sia fake, non la verifichiamo)
        $validJwt = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9' .
                   '.eyJleHAiOjEyMzQ1Njc4OTAsInN1YiI6InRlc3QifQ' .
                   '.TJVA95OrM7E2cBab30RMHrHDcEfxjoYZgeFONFh7HgQ';

        $exp = JwtDecoder::decodeExpiration($validJwt);

        $this->assertSame(1234567890, $exp);
    }

    /**
     * Test: JWT con payload malformato ritorna null (nessuna eccezione).
     */
    public function testDecodeExpirationWithMalformedPayload(): void
    {
        // JWT con solo 2 parti (manca la firma)
        $malformed = 'eyJhbGciOiJIUzI1NiJ9.invalid';

        $exp = JwtDecoder::decodeExpiration($malformed);

        $this->assertNull($exp);
    }

    /**
     * Test: stringa completamente non-JWT ritorna null.
     */
    public function testDecodeExpirationWithNonJwt(): void
    {
        $notJwt = 'this is not a jwt';

        $exp = JwtDecoder::decodeExpiration($notJwt);

        $this->assertNull($exp);
    }

    /**
     * Test: JWT valido ma senza claim `exp` ritorna null.
     */
    public function testDecodeExpirationWithoutExpClaim(): void
    {
        // JWT con payload {"sub":"test"} (nessun exp)
        $jwtNoExp = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9' .
                   '.eyJzdWIiOiJ0ZXN0In0' .
                   '.SflKxwRJSMeKKF2QT4fwpMeJf36POk6yJV_adQssw5c';

        $exp = JwtDecoder::decodeExpiration($jwtNoExp);

        $this->assertNull($exp);
    }

    /**
     * Test: JWT con `exp` non-numerico ritorna null.
     */
    public function testDecodeExpirationWithNonNumericExp(): void
    {
        // JWT con payload {"exp":"not-a-number"}
        $jwtBadExp = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9' .
                    '.eyJleHAiOiJub3QtYS1udW1iZXIifQ' .
                    '.rH1z7dkCQBJZz3TA2wA3xQGzf5e3E-jL3oDr5BQxALc';

        $exp = JwtDecoder::decodeExpiration($jwtBadExp);

        $this->assertNull($exp);
    }

    /**
     * Test: JWT con payload JSON non-valido ritorna null.
     */
    public function testDecodeExpirationWithInvalidJson(): void
    {
        // Base64url di una stringa che non è JSON valido
        $invalidJson = base64_encode('not json') ?: 'error';
        $invalidJson = strtr($invalidJson, '+/', '-_');
        $jwtInvalidJson = "header.{$invalidJson}.signature";

        $exp = JwtDecoder::decodeExpiration($jwtInvalidJson);

        $this->assertNull($exp);
    }
}
