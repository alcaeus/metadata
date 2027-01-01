<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Codec;

use Alcaeus\Metadata\Codec\FloatCodec;
use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(FloatCodec::class)]
class FloatCodecTest extends TestCase
{
    public static function provideDecodableValues(): Generator
    {
        yield 'float' => [123.45, 123.45];
        yield 'int' => [123.0, 123];
        yield 'numeric string' => [1.5, '1.5'];
        yield 'integer string' => [2.0, '2'];
        yield 'exponent' => [100.0, '1e2'];
    }

    public static function provideUndecodableValues(): Generator
    {
        yield 'word' => ['abc'];
        yield 'empty string' => [''];
        yield 'leading whitespace' => [' 1.5'];
        yield 'trailing whitespace' => ['1.5 '];
        yield 'overflow' => ['1e999'];
        yield 'bool' => [true];
        yield 'null' => [null];
        yield 'array' => [[1]];
    }

    public static function provideEncodableValues(): Generator
    {
        yield 'float' => [1.5, 1.5];
        yield 'int' => [1.0, 1];
    }

    public static function provideUnencodableValues(): Generator
    {
        yield 'string' => ['1.5'];
        yield 'bool' => [true];
        yield 'null' => [null];
    }

    #[DataProvider('provideDecodableValues')]
    public function testDecode(mixed $expected, mixed $value): void
    {
        $type = new FloatCodec();

        self::assertTrue($type->canDecode($value));
        self::assertSame($expected, $type->decode($value));
    }

    #[DataProvider('provideUndecodableValues')]
    public function testDecodeRejectsValuesThatWouldLoseInformation(mixed $value): void
    {
        $type = new FloatCodec();
        self::assertFalse($type->canDecode($value));

        $this->expectException(UnsupportedValue::class);
        $type->decode($value);
    }

    #[DataProvider('provideEncodableValues')]
    public function testEncode(mixed $expected, mixed $value): void
    {
        $type = new FloatCodec();

        self::assertTrue($type->canEncode($value));
        self::assertSame($expected, $type->encode($value));
    }

    #[DataProvider('provideUnencodableValues')]
    public function testEncodeOnlyAcceptsNativeValues(mixed $value): void
    {
        $type = new FloatCodec();
        self::assertFalse($type->canEncode($value));

        $this->expectException(UnsupportedValue::class);
        $type->encode($value);
    }

    public function testCanDecodeExactly(): void
    {
        $type = new FloatCodec();

        self::assertTrue($type->canDecodeExactly(1));
        self::assertFalse($type->canDecodeExactly('1'));
    }
}
