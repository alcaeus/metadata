<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Type;

use Alcaeus\Metadata\Type\IntType;
use Alcaeus\Metadata\Type\Nullable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Nullable::class)]
class NullableTest extends TestCase
{
    public function testNullIsKept(): void
    {
        $type = new Nullable(new IntType());

        self::assertTrue($type->canDecode(null));
        self::assertTrue($type->canEncode(null));
        self::assertNull($type->decode(null));
        self::assertNull($type->encode(null));
    }

    public function testOtherValuesAreHandledByWrappedType(): void
    {
        $type = new Nullable(new IntType());

        self::assertSame(1, $type->decode('1'));
        self::assertSame(1, $type->encode('1'));
    }

    public function testWrappedTypes(): void
    {
        $inner = new IntType();

        self::assertSame([$inner], (new Nullable($inner))->getWrappedTypes());
    }
}
