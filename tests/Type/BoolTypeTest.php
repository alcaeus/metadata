<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Type;

use Alcaeus\Metadata\Type\BoolType;
use Generator;
use MongoDB\Exception\UnsupportedValueException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(BoolType::class)]
class BoolTypeTest extends TestCase
{
    public static function provideDecodableValues(): Generator
    {
        yield 'true' => [true, true];
        yield 'false' => [false, false];
        yield 'int 1' => [true, 1];
        yield 'int 0' => [false, 0];
        yield 'string 1' => [true, '1'];
        yield 'string 0' => [false, '0'];
        yield 'string true' => [true, 'true'];
        yield 'string false' => [false, 'false'];
    }

    public static function provideUndecodableValues(): Generator
    {
        yield 'word' => ['yes'];
        yield 'other int' => [2];
        yield 'float' => [1.0];
        yield 'null' => [null];
        yield 'array' => [[]];
    }

    public static function provideEncodableValues(): Generator
    {
        yield 'true' => [true, true];
        yield 'false' => [false, false];
    }

    public static function provideUnencodableValues(): Generator
    {
        yield 'int' => [1];
        yield 'string' => ['1'];
        yield 'null' => [null];
    }

    #[DataProvider('provideDecodableValues')]
    public function testDecode(mixed $expected, mixed $value): void
    {
        $type = new BoolType();

        self::assertTrue($type->canDecode($value));
        self::assertSame($expected, $type->decode($value));
    }

    #[DataProvider('provideUndecodableValues')]
    public function testDecodeRejectsValuesThatWouldLoseInformation(mixed $value): void
    {
        $type = new BoolType();
        self::assertFalse($type->canDecode($value));

        $this->expectException(UnsupportedValueException::class);
        $type->decode($value);
    }

    #[DataProvider('provideEncodableValues')]
    public function testEncode(mixed $expected, mixed $value): void
    {
        $type = new BoolType();

        self::assertTrue($type->canEncode($value));
        self::assertSame($expected, $type->encode($value));
    }

    #[DataProvider('provideUnencodableValues')]
    public function testEncodeOnlyAcceptsNativeValues(mixed $value): void
    {
        $type = new BoolType();
        self::assertFalse($type->canEncode($value));

        $this->expectException(UnsupportedValueException::class);
        $type->encode($value);
    }

    public function testCanDecodeExactly(): void
    {
        $type = new BoolType();

        self::assertTrue($type->canDecodeExactly(false));
        self::assertFalse($type->canDecodeExactly('false'));
    }
}
