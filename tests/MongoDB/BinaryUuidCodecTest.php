<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\MongoDB;

use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;
use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\MongoDB\BinaryUuidCodec;
use Alcaeus\Metadata\MongoDB\MongoDBFormat;
use MongoDB\BSON\Binary;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Uid\UuidV4;

use function str_repeat;

#[CoversClass(BinaryUuidCodec::class)]
#[CoversClass(MongoDBFormat::class)]
class BinaryUuidCodecTest extends TestCase
{
    /** @return iterable<string, array{mixed}> */
    public static function provideInvalidValues(): iterable
    {
        yield 'not binary' => ['abc'];
        yield 'other subtype' => [new Binary(str_repeat('a', 16), Binary::TYPE_GENERIC)];
    }

    #[DataProvider('provideInvalidValues')]
    public function testInvalidValuesAreRejected(mixed $value): void
    {
        self::assertFalse((new BinaryUuidCodec())->canDecode($value));

        $this->expectException(UnsupportedValue::class);
        (new BinaryUuidCodec())->decode($value);
    }

    public function testOnlyItsOwnTypeCanBeEncoded(): void
    {
        self::assertFalse((new BinaryUuidCodec())->canEncode('value'));

        $this->expectException(UnsupportedValue::class);
        (new BinaryUuidCodec())->encode('value');
    }

    public function testRoundTrip(): void
    {
        $uuid = Uuid::v4();
        $binary = (new BinaryUuidCodec())->encode($uuid);

        self::assertSame(Binary::TYPE_UUID, $binary->getType());
        self::assertEquals($uuid, (new BinaryUuidCodec(UuidV4::class))->decode($binary));
    }

    public function testTheFormatStoresUuidsAsBinary(): void
    {
        self::assertEquals(
            new BinaryUuidCodec(),
            (new MongoDBFormat())->codecFor(Type::object(Uuid::class), new MetadataRegistry()),
        );
    }

    public function testOtherVersionsAreRejectedForASubclass(): void
    {
        $binary = (new BinaryUuidCodec())->encode(Uuid::v7());

        self::assertFalse((new BinaryUuidCodec(UuidV4::class))->canDecode($binary));
    }
}
