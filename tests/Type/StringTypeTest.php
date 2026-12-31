<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Type;

use Alcaeus\Metadata\Type\StringType;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(StringType::class)]
class StringTypeTest extends TestCase
{
    public static function provideValues(): Generator
    {
        yield 'string' => ['test', 'test'];
        yield 'int' => ['123', 123];
        yield 'float' => ['123.45', 123.45];
        yield 'bool true' => ['1', true];
        yield 'bool false' => ['', false];
        yield 'null' => ['', null];
        yield 'array' => ['Array', [1, 2, 3]];
    }

    public static function provideSupportedValues(): Generator
    {
        yield 'accepted 0' => [true, ''];
        yield 'accepted 1' => [true, 'test'];
        yield 'rejected 0' => [false, 123];
        yield 'rejected 1' => [false, true];
        yield 'rejected 2' => [false, null];
        yield 'rejected 3' => [false, []];
    }

    #[DataProvider('provideSupportedValues')]
    public function testCanDecodeAndCanEncodeOnlyAcceptNativeValues(bool $expected, mixed $value): void
    {
        $type = new StringType();

        self::assertSame($expected, $type->canDecode($value));
        self::assertSame($expected, $type->canEncode($value));
    }

    #[DataProvider('provideValues')]
    public function testDecode(mixed $expected, mixed $value): void
    {
        $type = new StringType();

        self::assertSame($expected, $type->decode($value));
    }

    #[DataProvider('provideValues')]
    public function testEncode(mixed $expected, mixed $value): void
    {
        $type = new StringType();

        self::assertSame($expected, $type->encode($value));
    }
}
