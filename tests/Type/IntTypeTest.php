<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Type;

use Alcaeus\Metadata\Type\IntType;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(IntType::class)]
class IntTypeTest extends TestCase
{
    public static function provideValues(): Generator
    {
        yield 'string' => [0, 'test'];
        yield 'int' => [123, 123];
        yield 'float' => [123, 123.45];
        yield 'bool true' => [1, true];
        yield 'bool false' => [0, false];
        yield 'null' => [0, null];
        yield 'array' => [1, [1, 2, 3]];
    }

    public static function provideSupportedValues(): Generator
    {
        yield 'accepted 0' => [true, 0];
        yield 'accepted 1' => [true, 123];
        yield 'rejected 0' => [false, '123'];
        yield 'rejected 1' => [false, 1.5];
        yield 'rejected 2' => [false, true];
        yield 'rejected 3' => [false, null];
        yield 'rejected 4' => [false, []];
    }

    #[DataProvider('provideSupportedValues')]
    public function testCanDecodeAndCanEncodeOnlyAcceptNativeValues(bool $expected, mixed $value): void
    {
        $type = new IntType();

        self::assertSame($expected, $type->canDecode($value));
        self::assertSame($expected, $type->canEncode($value));
    }

    #[DataProvider('provideValues')]
    public function testDecode(mixed $expected, mixed $value): void
    {
        $type = new IntType();

        self::assertSame($expected, $type->decode($value));
    }

    #[DataProvider('provideValues')]
    public function testEncode(mixed $expected, mixed $value): void
    {
        $type = new IntType();

        self::assertSame($expected, $type->encode($value));
    }
}
