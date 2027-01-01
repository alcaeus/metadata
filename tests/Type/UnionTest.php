<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Type;

use Alcaeus\Metadata\DocumentMetadataStore;
use Alcaeus\Metadata\Type\DateTime;
use Alcaeus\Metadata\Type\IntType;
use Alcaeus\Metadata\Type\ObjectType;
use Alcaeus\Metadata\Type\StringType;
use Alcaeus\Metadata\Type\TypeGuesser;
use Alcaeus\Metadata\Type\Union;
use DateTimeImmutable;
use Generator;
use MongoDB\BSON\Document as BSONDocument;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Exception\UnsupportedValueException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\TypeInfo\Type as TypeInfo;

#[CoversClass(Union::class)]
class UnionTest extends TestCase
{
    public function testCanDecodeReturnsTrueIfOneTypeCanDecode(): void
    {
        $type = $this->createUnionType();

        $bsonDocument = BSONDocument::fromPHP(['foo' => 'bar']);

        self::assertTrue($type->canDecode($bsonDocument));
        self::assertTrue($type->canDecode(new UTCDateTime()));
    }

    public function testCanDecodeReturnsFalseIfNoTypeCanDecode(): void
    {
        $type = $this->createUnionType();

        self::assertFalse($type->canDecode((object) ['foo' => 'bar']));
        self::assertFalse($type->canDecode('just a string'));
    }

    public function testDecodeWithBSONDocument(): void
    {
        $type = $this->createUnionType();

        $result = $type->decode(BSONDocument::fromPHP(['foo' => 'bar']));

        self::assertEquals((object) ['foo' => 'bar'], $result);
    }

    public function testDecodeWithUTCDateTime(): void
    {
        $type = $this->createUnionType();

        $bsonDateTime = new UTCDateTime();
        $result = $type->decode($bsonDateTime);

        self::assertInstanceOf(DateTimeImmutable::class, $result);
        self::assertEquals($bsonDateTime->toDateTime(), $result);
    }

    public function testDecodeWithUnsupportedValue(): void
    {
        $type = $this->createUnionType();

        $this->expectExceptionObject(UnsupportedValueException::invalidDecodableValue('just a string'));

        $type->decode('just a string');
    }

    public function testCanEncodeReturnsTrueIfOneTypeCanEncode(): void
    {
        $type = $this->createUnionType();

        self::assertTrue($type->canEncode((object) ['foo' => 'bar']));
        self::assertTrue($type->canEncode(new DateTimeImmutable()));
    }

    public function testCanEncodeReturnsFalseIfNoTypeCanEncode(): void
    {
        $type = $this->createUnionType();

        self::assertFalse($type->canEncode(BSONDocument::fromPHP(['foo' => 'bar'])));
        self::assertFalse($type->canEncode(['foo' => 'bar']));
        self::assertFalse($type->canEncode('just a string'));
    }

    public function testEncodeWithStdClass(): void
    {
        $type = $this->createUnionType();

        $result = $type->encode((object) ['foo' => 'bar']);

        self::assertEquals(BSONDocument::fromPHP(['foo' => 'bar']), $result);
    }

    public function testEncodeWithDateTimeImmutable(): void
    {
        $type = $this->createUnionType();

        $dateTimeImmutable = new DateTimeImmutable();
        $result = $type->encode($dateTimeImmutable);

        self::assertInstanceOf(UTCDateTime::class, $result);
        self::assertEquals(new UTCDateTime($dateTimeImmutable), $result);
    }

    public function testEncodeWithUnsupportedValue(): void
    {
        $type = $this->createUnionType();

        $this->expectExceptionObject(UnsupportedValueException::invalidEncodableValue('just a string'));

        $type->encode('just a string');
    }

    #[DataProvider('provideScalarUnionValues')]
    public function testGuessedScalarUnionKeepsTheTypeOfTheValue(TypeInfo $typeInfo, mixed $value): void
    {
        $type = TypeGuesser::guessType($typeInfo, new DocumentMetadataStore());

        self::assertSame($value, $type->encode($value));
        self::assertSame($value, $type->decode($value));
    }

    public static function provideScalarUnionValues(): Generator
    {
        $intOrString = TypeInfo::union(TypeInfo::int(), TypeInfo::string());

        yield 'string in int|string' => [$intOrString, 'abc'];
        yield 'numeric string in int|string' => [$intOrString, '1'];
        yield 'int in int|string' => [$intOrString, 1];

        $intOrFloat = TypeInfo::union(TypeInfo::int(), TypeInfo::float());

        yield 'int in int|float' => [$intOrFloat, 1];
        yield 'float in int|float' => [$intOrFloat, 1.5];

        $boolOrString = TypeInfo::union(TypeInfo::bool(), TypeInfo::string());

        yield 'string in bool|string' => [$boolOrString, 'no'];
        yield 'bool in bool|string' => [$boolOrString, false];
    }

    #[DataProvider('provideConvertedUnionValues')]
    public function testDecodeConvertsValuesWithoutAnExactMatch(mixed $expected, TypeInfo $typeInfo, mixed $value): void
    {
        $type = TypeGuesser::guessType($typeInfo, new DocumentMetadataStore());

        self::assertSame($expected, $type->decode($value));
    }

    public static function provideConvertedUnionValues(): Generator
    {
        $intOrFloat = TypeInfo::union(TypeInfo::int(), TypeInfo::float());

        yield 'integer string in int|float' => [1, $intOrFloat, '1'];
        yield 'fraction string in int|float' => [1.5, $intOrFloat, '1.5'];

        $intOrBool = TypeInfo::union(TypeInfo::int(), TypeInfo::bool());

        yield 'word in int|bool' => [true, $intOrBool, 'true'];
    }

    /** Creates a union type that accepts an object or a UTC Date Time */
    private function createUnionType(): Union
    {
        return new Union(
            new ObjectType(),
            new DateTime(),
        );
    }

    public function testWrappedTypes(): void
    {
        $types = [new IntType(), new StringType()];

        self::assertSame($types, (new Union(...$types))->getWrappedTypes());
    }
}
