<?php

declare(strict_types=1);

namespace AndreaBallarin\ACubeItalyReceipts\Tests\ValueObjects;

use AndreaBallarin\ACubeItalyReceipts\ValueObjects\Address;
use PHPUnit\Framework\TestCase;

/**
 * Test per Address: hydration/serializzazione e validazione locale.
 */
class AddressTest extends TestCase
{
    /**
     * Test: fromArray/toArray fanno un round-trip corretto.
     */
    public function testFromArrayAndToArrayRoundTrip(): void
    {
        $data = [
            'street_address' => 'Via Roma',
            'street_number' => '12',
            'zip_code' => '00100',
            'city' => 'Roma',
            'province' => 'RM',
        ];

        $address = Address::fromArray($data);

        $this->assertSame('Via Roma', $address->streetAddress);
        $this->assertSame('12', $address->streetNumber);
        $this->assertSame('00100', $address->zipCode);
        $this->assertSame('Roma', $address->city);
        $this->assertSame('RM', $address->province);
        $this->assertSame($data, $address->toArray());
    }

    /**
     * Test: ogni campo vuoto solleva InvalidArgumentException locale.
     *
     * @dataProvider emptyFieldProvider
     */
    public function testConstructorThrowsOnEmptyField(string $field): void
    {
        $args = [
            'streetAddress' => 'Via Roma',
            'streetNumber' => '12',
            'zipCode' => '00100',
            'city' => 'Roma',
            'province' => 'RM',
        ];
        $args[$field] = '';

        $this->expectException(\InvalidArgumentException::class);

        new Address(...$args);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function emptyFieldProvider(): array
    {
        return [
            'streetAddress' => ['streetAddress'],
            'streetNumber' => ['streetNumber'],
            'zipCode' => ['zipCode'],
            'city' => ['city'],
            'province' => ['province'],
        ];
    }
}
