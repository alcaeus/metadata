<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Type;

use Alcaeus\Metadata\Type\StringType;
use Generator;
use MongoDB\Exception\UnsupportedValueException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Stringable;

#[CoversClass(StringType::class)]
class StringTypeTest extends TestCase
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
        $type = new StringType();

        self::assertTrue($type->canDecode($value));
        self::assertSame($expected, $type->decode($value));
    }

    #[DataProvider('provideUndecodableValues')]
    public function testDecodeRejectsValuesThatWouldLoseInformation(mixed $value): void
    {
        $type = new StringType();
        self::assertFalse($type->canDecode($value));

        $this->expectException(UnsupportedValueException::class);
        $type->decode($value);
    }

    #[DataProvider('provideEncodableValues')]
    public function testEncode(mixed $expected, mixed $value): void
    {
        $type = new StringType();

        self::assertTrue($type->canEncode($value));
        self::assertSame($expected, $type->encode($value));
    }

    #[DataProvider('provideUnencodableValues')]
    public function testEncodeOnlyAcceptsNativeValues(mixed $value): void
    {
        $type = new StringType();
        self::assertFalse($type->canEncode($value));

        $this->expectException(UnsupportedValueException::class);
        $type->encode($value);
    }

    public function testCanDecodeExactly(): void
    {
        $type = new StringType();

        self::assertTrue($type->canDecodeExactly('1'));
        self::assertFalse($type->canDecodeExactly(1));
    }
}
