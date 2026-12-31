<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Type;

use Alcaeus\Metadata\Type\BoolType;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(BoolType::class)]
class BoolTypeTest extends TestCase
{
    public static function provideValues(): Generator
    {
        yield 'string' => [true, 'test'];
        yield 'int' => [true, 123];
        yield 'float' => [true, 123.45];
        yield 'bool true' => [true, true];
        yield 'bool false' => [false, false];
        yield 'null' => [false, null];
        yield 'array' => [true, [1, 2, 3]];
    }

    public static function provideSupportedValues(): Generator
    {
        yield 'accepted 0' => [true, true];
        yield 'accepted 1' => [true, false];
        yield 'rejected 0' => [false, '1'];
        yield 'rejected 1' => [false, 1];
        yield 'rejected 2' => [false, null];
        yield 'rejected 3' => [false, []];
    }

    #[DataProvider('provideSupportedValues')]
    public function testCanDecodeAndCanEncodeOnlyAcceptNativeValues(bool $expected, mixed $value): void
    {
        $type = new BoolType();

        self::assertSame($expected, $type->canDecode($value));
        self::assertSame($expected, $type->canEncode($value));
    }

    #[DataProvider('provideValues')]
    public function testDecode(mixed $expected, mixed $value): void
    {
        $type = new BoolType();

        self::assertSame($expected, $type->decode($value));
    }

    #[DataProvider('provideValues')]
    public function testEncode(mixed $expected, mixed $value): void
    {
        $type = new BoolType();

        self::assertSame($expected, $type->encode($value));
    }
}
