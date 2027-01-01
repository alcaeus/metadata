<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Type;

use Alcaeus\Metadata\Type\Enum;
use Alcaeus\Tests\Metadata\Type\Fixtures\Priority;
use Alcaeus\Tests\Metadata\Type\Fixtures\Suit;
use MongoDB\Exception\UnsupportedValueException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Enum::class)]
class EnumTest extends TestCase
{
    public function testStringBackedEnum(): void
    {
        $type = new Enum(Suit::class);

        self::assertSame('h', $type->encode(Suit::Hearts));
        self::assertSame(Suit::Hearts, $type->decode('h'));
        self::assertFalse($type->canDecode('x'));
        self::assertFalse($type->canDecode(1));
        self::assertTrue($type->canDecodeExactly('h'));
        self::assertFalse($type->canEncode('h'));
    }

    public function testIntBackedEnum(): void
    {
        $type = new Enum(Priority::class);

        self::assertSame(2, $type->encode(Priority::High));
        self::assertSame(Priority::High, $type->decode(2));
        self::assertSame(Priority::High, $type->decode('2'));
        self::assertFalse($type->canDecodeExactly('2'));
        self::assertTrue($type->canDecodeExactly(2));
        self::assertFalse($type->canDecode('high'));
        self::assertFalse($type->canDecode(3));
    }

    public function testDecodingUnknownValueFails(): void
    {
        $this->expectExceptionObject(UnsupportedValueException::invalidDecodableValue('x'));

        new Enum(Suit::class)->decode('x');
    }

    public function testEncodingNonEnumFails(): void
    {
        $this->expectExceptionObject(UnsupportedValueException::invalidEncodableValue('h'));

        new Enum(Suit::class)->encode('h');
    }
}
