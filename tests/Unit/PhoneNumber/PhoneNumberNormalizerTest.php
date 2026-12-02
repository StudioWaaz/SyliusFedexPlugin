<?php

declare(strict_types=1);

namespace Tests\Waaz\SyliusFedexPlugin\Unit\PhoneNumber;

use PHPUnit\Framework\TestCase;
use Waaz\SyliusFedexPlugin\PhoneNumber\PhoneNumberNormalizer;

final class PhoneNumberNormalizerTest extends TestCase
{
    /**
     * @dataProvider provideNormalizableNumbers
     */
    public function testNormalizesToFedexDigits(string $number, ?string $region, string $expectedNumber, string $expectedCountryCode): void
    {
        $normalized = (new PhoneNumberNormalizer())->normalize($number, $region);

        $this->assertNotNull($normalized);
        $this->assertSame($expectedNumber, $normalized['number']);
        $this->assertSame($expectedCountryCode, $normalized['countryCode']);
    }

    /**
     * @return iterable<string, array{0: string, 1: string|null, 2: string, 3: string}>
     */
    public function provideNormalizableNumbers(): iterable
    {
        yield 'french national with spaces' => ['06 12 34 56 78', 'FR', '33612345678', '33'];
        yield 'french national with dots' => ['06.12.34.56.78', 'FR', '33612345678', '33'];
        yield 'french international' => ['+33 6 12 34 56 78', null, '33612345678', '33'];
        yield 'lowercase region' => ['0612345678', 'fr', '33612345678', '33'];
        yield 'belgian international' => ['+32 470 12 34 56', null, '32470123456', '32'];
        yield 'us national stays 10 digits' => ['2015550123', 'US', '2015550123', '1'];
        yield 'us international stays 10 digits' => ['+1 201 555 0123', null, '2015550123', '1'];
        yield 'canadian number stays 10 digits' => ['+1 613 555 0123', null, '6135550123', '1'];
    }

    /**
     * @dataProvider provideUnusableNumbers
     */
    public function testReturnsNullForUnusableNumbers(?string $number, ?string $region): void
    {
        $this->assertNull((new PhoneNumberNormalizer())->normalize($number, $region));
    }

    /**
     * @return iterable<string, array{0: string|null, 1: string|null}>
     */
    public function provideUnusableNumbers(): iterable
    {
        yield 'null' => [null, 'FR'];
        yield 'empty string' => ['', 'FR'];
        yield 'placeholder value' => ['0000000000', 'FR'];
        yield 'letters' => ['not a phone', 'FR'];
        yield 'too short' => ['123', 'FR'];
        yield 'national without region' => ['0612345678', null];
    }
}
