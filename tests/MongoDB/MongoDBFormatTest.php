<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\MongoDB;

use Alcaeus\Metadata\Codec\BoolCodec;
use Alcaeus\Metadata\Codec\Codec;
use Alcaeus\Metadata\Codec\EnumCodec;
use Alcaeus\Metadata\Codec\FloatCodec;
use Alcaeus\Metadata\Codec\IntCodec;
use Alcaeus\Metadata\Codec\MixedCodec;
use Alcaeus\Metadata\Codec\NullableCodec;
use Alcaeus\Metadata\Codec\StringCodec;
use Alcaeus\Metadata\Codec\UnionCodec;
use Alcaeus\Metadata\Exception\Format\UnsupportedType;
use Alcaeus\Metadata\Format\BaseFormat;
use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\MongoDB\DateTimeCodec;
use Alcaeus\Metadata\MongoDB\ListCodec;
use Alcaeus\Metadata\MongoDB\MapCodec;
use Alcaeus\Metadata\MongoDB\MongoDBFormat;
use Alcaeus\Metadata\MongoDB\ObjectCodec;
use Alcaeus\Metadata\MongoDB\ObjectIdCodec;
use Alcaeus\Metadata\MongoDB\PlainObjectCodec;
use Alcaeus\Tests\Metadata\Attribute\Fixtures\TestDocument;
use Alcaeus\Tests\Metadata\Type\Fixtures\Suit;
use Alcaeus\Tests\Metadata\Type\Fixtures\TestClass;
use Alcaeus\Tests\Metadata\Type\Fixtures\UnitSuit;
use DateTimeImmutable;
use DateTimeInterface;
use Generator;
use InvalidArgumentException;
use MongoDB\BSON\ObjectId as BSONObjectId;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Stringable;
use Symfony\Component\TypeInfo\Type as TypeInfo;

#[CoversClass(MongoDBFormat::class)]
#[CoversClass(BaseFormat::class)]
#[CoversClass(UnsupportedType::class)]
class MongoDBFormatTest extends TestCase
{
    #[DataProvider('provideTypesToGuess')]
    public function testCodecForType(Codec $expectedType, TypeInfo $type): void
    {
        self::assertEquals(
            $expectedType,
            (new MongoDBFormat())->codecFor($type, new MetadataRegistry()),
        );
    }

    public static function provideTypesToGuess(): Generator
    {
        yield 'String' => [
            new StringCodec(),
            TypeInfo::string(),
        ];

        yield 'Int' => [
            new IntCodec(),
            TypeInfo::int(),
        ];

        yield 'Float' => [
            new FloatCodec(),
            TypeInfo::float(),
        ];

        yield 'Bool' => [
            new BoolCodec(),
            TypeInfo::bool(),
        ];

        yield 'Object without type' => [
            new PlainObjectCodec(),
            TypeInfo::object(),
        ];

        yield 'Object with class name' => [
            new PlainObjectCodec(TestClass::class),
            TypeInfo::object(TestClass::class),
        ];

        yield 'Nullable string' => [
            new NullableCodec(new StringCodec()),
            TypeInfo::nullable(TypeInfo::string()),
        ];

        yield 'Nullable union' => [
            new NullableCodec(new UnionCodec(new IntCodec(), new StringCodec())),
            TypeInfo::nullable(TypeInfo::union(TypeInfo::int(), TypeInfo::string())),
        ];

        yield 'List without value type specified' => [
            new ListCodec(new MixedCodec()),
            TypeInfo::list(),
        ];

        yield 'Hash without value type specified' => [
            new MapCodec(new MixedCodec()),
            TypeInfo::array(),
        ];

        yield 'List with value type specified' => [
            new ListCodec(new PlainObjectCodec(TestClass::class)),
            TypeInfo::list(TypeInfo::object(TestClass::class)),
        ];

        yield 'Hash with value type specified' => [
            new MapCodec(new PlainObjectCodec(TestClass::class)),
            TypeInfo::array(TypeInfo::object(TestClass::class)),
        ];

        yield 'Union type' => [
            new UnionCodec(
                new PlainObjectCodec(TestClass::class),
                new DateTimeCodec(),
            ),
            TypeInfo::union(TypeInfo::object(TestClass::class), TypeInfo::object(DateTimeImmutable::class)),
        ];

        yield 'DateTimeInterface' => [
            new DateTimeCodec(DateTimeImmutable::class),
            TypeInfo::object(DateTimeInterface::class),
        ];

        yield 'Backed enum' => [
            new EnumCodec(Suit::class, new StringCodec()),
            TypeInfo::enum(Suit::class),
        ];

        yield 'Enum takes precedence over its backing type' => [
            new UnionCodec(new EnumCodec(Suit::class, new StringCodec()), new StringCodec()),
            TypeInfo::union(TypeInfo::string(), TypeInfo::enum(Suit::class)),
        ];

        yield 'ObjectId' => [
            new ObjectIdCodec(),
            TypeInfo::object(BSONObjectId::class),
        ];
    }

    public function testMappedClassIsEmbedded(): void
    {
        $registry = new MetadataRegistry();

        self::assertInstanceOf(ObjectCodec::class, (new MongoDBFormat())->codecFor(TypeInfo::object(TestDocument::class), $registry));
    }

    public function testRegisteredCodecWins(): void
    {
        $codec = new MixedCodec();
        $format = new MongoDBFormat();
        $format->register(TestClass::class, $codec);

        self::assertSame($codec, $format->codecFor(TypeInfo::object(TestClass::class), new MetadataRegistry()));
    }

    public function testUnsupportedBuiltinTypesAreRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new MongoDBFormat())->codecFor(TypeInfo::callable(), new MetadataRegistry());
    }

    public function testUnitEnumsAreNotSupported(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new MongoDBFormat())->codecFor(TypeInfo::enum(UnitSuit::class), new MetadataRegistry());
    }

    public function testIntersectionTypesAreNotSupported(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new MongoDBFormat())->codecFor(
            TypeInfo::intersection(
                TypeInfo::object(TestClass::class),
                TypeInfo::object(Stringable::class),
            ),
            new MetadataRegistry(),
        );
    }

    public function testMissingClassIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Class "MissingClass" does not exist.');

        (new MongoDBFormat())->codecFor(TypeInfo::object('MissingClass'), new MetadataRegistry());
    }
}
