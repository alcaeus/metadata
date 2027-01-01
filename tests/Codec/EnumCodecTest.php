<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Codec;

use Alcaeus\Metadata\Codec\EnumCodec;
use Alcaeus\Metadata\Codec\IntCodec;
use Alcaeus\Metadata\Codec\StringCodec;
use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;
use Alcaeus\Tests\Metadata\Type\Fixtures\Priority;
use Alcaeus\Tests\Metadata\Type\Fixtures\Suit;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(EnumCodec::class)]
class EnumCodecTest extends TestCase
{
    public function testStringBackedEnum(): void
    {
        $type = new EnumCodec(Suit::class, new StringCodec());

        self::assertSame('h', $type->encode(Suit::Hearts));
        self::assertSame(Suit::Hearts, $type->decode('h'));
        self::assertFalse($type->canDecode('x'));
        self::assertFalse($type->canDecode(1));
        self::assertTrue($type->canDecodeExactly('h'));
        self::assertFalse($type->canEncode('h'));
    }

    public function testIntBackedEnum(): void
    {
        $type = new EnumCodec(Priority::class, new IntCodec());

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
        $this->expectExceptionObject(UnsupportedValue::invalidDecodableValue('x'));

        new EnumCodec(Suit::class, new StringCodec())->decode('x');
    }

    public function testEncodingNonEnumFails(): void
    {
        $this->expectExceptionObject(UnsupportedValue::invalidEncodableValue('h'));

        new EnumCodec(Suit::class, new StringCodec())->encode('h');
    }
}
