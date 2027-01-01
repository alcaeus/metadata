<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Codec;

use Alcaeus\Metadata\Codec\IntCodec;
use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(IntCodec::class)]
class IntCodecTest extends TestCase
{
    public static function provideDecodableValues(): Generator
    {
        yield 'int' => [123, 123];
        yield 'numeric string' => [123, '123'];
        yield 'negative string' => [-3, '-3'];
        yield 'leading zero' => [42, '042'];
    }

    public static function provideUndecodableValues(): Generator
    {
        yield 'word' => ['abc'];
        yield 'fraction string' => ['42.5'];
        yield 'empty string' => [''];
        yield 'plus sign' => ['+1'];
        yield 'whitespace' => [' 1'];
        yield 'trailing newline' => ["1\n"];
        yield 'overflow' => ['99999999999999999999'];
        yield 'float' => [42.0];
        yield 'bool' => [true];
        yield 'null' => [null];
        yield 'array' => [[1]];
    }

    public static function provideEncodableValues(): Generator
    {
        yield 'int' => [123, 123];
    }

    public static function provideUnencodableValues(): Generator
    {
        yield 'string' => ['123'];
        yield 'float' => [1.5];
        yield 'null' => [null];
    }

    #[DataProvider('provideDecodableValues')]
    public function testDecode(mixed $expected, mixed $value): void
    {
        $type = new IntCodec();

        self::assertTrue($type->canDecode($value));
        self::assertSame($expected, $type->decode($value));
    }

    #[DataProvider('provideUndecodableValues')]
    public function testDecodeRejectsValuesThatWouldLoseInformation(mixed $value): void
    {
        $type = new IntCodec();
        self::assertFalse($type->canDecode($value));

        $this->expectException(UnsupportedValue::class);
        $type->decode($value);
    }

    #[DataProvider('provideEncodableValues')]
    public function testEncode(mixed $expected, mixed $value): void
    {
        $type = new IntCodec();

        self::assertTrue($type->canEncode($value));
        self::assertSame($expected, $type->encode($value));
    }

    #[DataProvider('provideUnencodableValues')]
    public function testEncodeOnlyAcceptsNativeValues(mixed $value): void
    {
        $type = new IntCodec();
        self::assertFalse($type->canEncode($value));

        $this->expectException(UnsupportedValue::class);
        $type->encode($value);
    }

    public function testCanDecodeExactly(): void
    {
        $type = new IntCodec();

        self::assertTrue($type->canDecodeExactly(1));
        self::assertFalse($type->canDecodeExactly('1'));
    }
}
