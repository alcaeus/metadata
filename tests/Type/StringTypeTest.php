<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Type;

use Alcaeus\Metadata\Type\StringType;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function restore_error_handler;
use function set_error_handler;

use const E_WARNING;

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

    public function testCastingAnArrayTriggersAWarning(): void
    {
        $type = new StringType();
        $warnings = [];
        set_error_handler(static function (int $level, string $message) use (&$warnings): bool {
            $warnings[] = $message;

            return true;
        }, E_WARNING);

        try {
            self::assertSame('Array', $type->decode([1, 2, 3]));
            self::assertSame('Array', $type->encode([1, 2, 3]));
        } finally {
            restore_error_handler();
        }

        self::assertSame(['Array to string conversion', 'Array to string conversion'], $warnings);
    }
}
