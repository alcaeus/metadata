<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Codec;

use Alcaeus\Metadata\Codec\StringUuidCodec;
use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Uid\UuidV4;
use Symfony\Component\Uid\UuidV7;

#[CoversClass(StringUuidCodec::class)]
class StringUuidCodecTest extends TestCase
{
    /** @return iterable<string, array{mixed}> */
    public static function provideInvalidValues(): iterable
    {
        yield 'not a string' => [1];
        yield 'not a UUID' => ['abc'];
    }

    #[DataProvider('provideInvalidValues')]
    public function testInvalidValuesAreRejected(mixed $value): void
    {
        self::assertFalse((new StringUuidCodec())->canDecode($value));

        $this->expectException(UnsupportedValue::class);
        (new StringUuidCodec())->decode($value);
    }

    public function testOnlyItsOwnTypeCanBeEncoded(): void
    {
        self::assertFalse((new StringUuidCodec())->canEncode('value'));

        $this->expectException(UnsupportedValue::class);
        (new StringUuidCodec())->encode('value');
    }

    public function testRoundTrip(): void
    {
        $uuid = Uuid::v7();
        $decoded = (new StringUuidCodec(UuidV7::class))->decode($uuid->toRfc4122());

        self::assertEquals($uuid, $decoded);
        self::assertSame($uuid->toRfc4122(), (new StringUuidCodec())->encode($decoded));
    }

    public function testOtherVersionsAreRejectedForASubclass(): void
    {
        self::assertFalse((new StringUuidCodec(UuidV4::class))->canDecode(Uuid::v7()->toRfc4122()));
    }
}
