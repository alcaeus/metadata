<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Codec;

use Alcaeus\Metadata\Codec\IntCodec;
use Alcaeus\Metadata\Codec\NullableCodec;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(NullableCodec::class)]
class NullableCodecTest extends TestCase
{
    public function testNullIsKept(): void
    {
        $type = new NullableCodec(new IntCodec());

        self::assertTrue($type->canDecode(null));
        self::assertTrue($type->canEncode(null));
        self::assertNull($type->decode(null));
        self::assertNull($type->encode(null));
    }

    public function testOtherValuesAreHandledByWrappedType(): void
    {
        $type = new NullableCodec(new IntCodec());

        self::assertSame(1, $type->decode('1'));
        self::assertSame(1, $type->encode(1));
    }
}
