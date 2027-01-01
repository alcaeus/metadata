<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Codec;

use Alcaeus\Metadata\Codec\StringCodec;
use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Stringable;

#[CoversClass(StringCodec::class)]
class StringCodecTest extends TestCase
{
    public static function provideDecodableValues(): Generator
    {
        yield 'string' => ['test', 'test'];
        yield 'int' => ['123', 123];
        yield 'float' => ['123.45', 123.45];
        yield 'stringable' => [
            'abc',
            new class implements Stringable {
                public function __toString(): string
                {
                    return 'abc';
                }
            },
        ];
    }

    public static function provideUndecodableValues(): Generator
    {
        yield 'bool' => [true];
        yield 'null' => [null];
        yield 'array' => [[1]];
    }

    public static function provideEncodableValues(): Generator
    {
        yield 'string' => ['test', 'test'];
        yield 'empty string' => ['', ''];
    }

    public static function provideUnencodableValues(): Generator
    {
        yield 'int' => [123];
        yield 'bool' => [true];
        yield 'null' => [null];
    }

    #[DataProvider('provideDecodableValues')]
    public function testDecode(mixed $expected, mixed $value): void
    {
        $type = new StringCodec();

        self::assertTrue($type->canDecode($value));
        self::assertSame($expected, $type->decode($value));
    }

    #[DataProvider('provideUndecodableValues')]
    public function testDecodeRejectsValuesThatWouldLoseInformation(mixed $value): void
    {
        $type = new StringCodec();
        self::assertFalse($type->canDecode($value));

        $this->expectException(UnsupportedValue::class);
        $type->decode($value);
    }

    #[DataProvider('provideEncodableValues')]
    public function testEncode(mixed $expected, mixed $value): void
    {
        $type = new StringCodec();

        self::assertTrue($type->canEncode($value));
        self::assertSame($expected, $type->encode($value));
    }

    #[DataProvider('provideUnencodableValues')]
    public function testEncodeOnlyAcceptsNativeValues(mixed $value): void
    {
        $type = new StringCodec();
        self::assertFalse($type->canEncode($value));

        $this->expectException(UnsupportedValue::class);
        $type->encode($value);
    }

    public function testCanDecodeExactly(): void
    {
        $type = new StringCodec();

        self::assertTrue($type->canDecodeExactly('1'));
        self::assertFalse($type->canDecodeExactly(1));
    }
}
