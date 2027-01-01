<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Json;

use Alcaeus\Metadata\Codec\ListCodec;
use Alcaeus\Metadata\Codec\MapCodec;
use Alcaeus\Metadata\Codec\MappedObjectCodec;
use Alcaeus\Metadata\Codec\PlainObjectCodec;
use Alcaeus\Metadata\Codec\StringDateTimeCodec;
use Alcaeus\Metadata\Codec\StringUuidCodec;
use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;
use Alcaeus\Metadata\Exception\Format\UnsupportedType;
use Alcaeus\Metadata\Json\JsonFormat;
use Alcaeus\Metadata\Json\ObjectCodec;
use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\MongoDB\MongoDBFormat;
use Alcaeus\Metadata\StoreMetadata;
use Alcaeus\Tests\Metadata\Fixtures\Account;
use Alcaeus\Tests\Metadata\Fixtures\Author;
use ArrayObject;
use DateTimeImmutable;
use MongoDB\BSON\Binary;
use MongoDB\BSON\Document as BSONDocument;
use MongoDB\BSON\ObjectId;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\Uid\Uuid;

use function assert;
use function json_decode;
use function json_encode;

#[CoversClass(JsonFormat::class)]
#[CoversClass(UnsupportedType::class)]
#[CoversClass(ObjectCodec::class)]
#[CoversClass(ListCodec::class)]
#[CoversClass(MapCodec::class)]
#[CoversClass(PlainObjectCodec::class)]
#[CoversClass(MappedObjectCodec::class)]
class JsonFormatTest extends TestCase
{
    private const string ID = '6f1a2c54-0b7e-4a8e-9b3d-5c2f1e8d7a10';

    private const string PARENT_ID = '0190a3f2-1c5b-7d3e-8a41-2b9c6d0e4f55';

    private const string JSON = '{"id":"' . self::ID . '","createdAt":"2025-03-04T05:06:07.000008+01:00",'
        . '"scores":[1,2],"labels":{},"settings":{"dark":true},"parent":{"id":"' . self::PARENT_ID . '",'
        . '"createdAt":null,"scores":[],"labels":{"a":"b"},"settings":null,"parent":null,"author":null},"author":5}';

    /** @return iterable<string, array{bool}> */
    public static function provideDecodeFlags(): iterable
    {
        yield 'objects' => [false];
        yield 'associative arrays' => [true];
    }

    #[DataProvider('provideDecodeFlags')]
    public function testRoundTrip(bool $associative): void
    {
        $codec = $this->createRegistry()->getCodec('accounts');

        $account = $codec->decode(json_decode(self::JSON, $associative));

        self::assertInstanceOf(Account::class, $account);
        self::assertSame(self::ID, $account->id->toRfc4122());
        self::assertEquals(new DateTimeImmutable('2025-03-04T05:06:07.000008+01:00'), $account->createdAt);
        self::assertSame([1, 2], $account->scores);
        self::assertSame([], $account->tags);
        self::assertSame(self::PARENT_ID, $account->parent?->id->toRfc4122());
        self::assertSame(['a' => 'b'], $account->parent->tags);
        self::assertSame(5, $account->author?->id);

        self::assertSame(self::JSON, json_encode($codec->encode($account)));
    }

    public function testDecodingIsLenient(): void
    {
        $account = $this->createRegistry()->getCodec('accounts')->decode(
            ['id' => self::ID, 'scores' => ['3'], 'createdAt' => '2025-03-04T05:06:07Z'],
        );

        assert($account instanceof Account);
        self::assertSame([3], $account->scores);
        self::assertEquals(new DateTimeImmutable('2025-03-04T05:06:07+00:00'), $account->createdAt);
    }

    public function testTheSameClassCanBeUsedInAnotherFormat(): void
    {
        $registry = $this->createRegistry();
        $account = $registry->getCodec('accounts')->decode(json_decode(self::JSON));

        $document = $registry->getCodec('mongo_accounts')->encode($account);

        assert($document instanceof BSONDocument);
        self::assertInstanceOf(Binary::class, $document->get('_id'));
        // The reference is stored as the referencing object is, not as the target store is
        self::assertSame(5, $document->get('author'));
    }

    public function testRecordsMustBeObjects(): void
    {
        $codec = $this->createRegistry()->getCodec('accounts');

        self::assertFalse($codec->canDecode([1, 2]));
        self::assertFalse($codec->canDecode('{}'));

        $this->expectException(UnsupportedValue::class);
        $codec->decode('{}');
    }

    public function testListsAndMapsRejectOtherValues(): void
    {
        $format = new JsonFormat();
        $list = $format->codecFor(Type::list(Type::int()), new MetadataRegistry());
        $map = $format->codecFor(Type::dict(Type::int()), new MetadataRegistry());
        $plain = $format->codecFor(Type::object(stdClass::class), new MetadataRegistry());

        self::assertFalse($list->canDecode(['a' => 1]));
        self::assertFalse($map->canDecode(1));
        self::assertFalse($map->canEncode(new stdClass()));
        self::assertFalse($plain->canEncode([]));

        foreach ([[$list, 'decode'], [$list, 'encode'], [$map, 'decode'], [$map, 'encode'], [$plain, 'decode'], [$plain, 'encode']] as [$codec, $method]) {
            try {
                $codec->$method(1);
                self::fail('Expected an exception');
            } catch (UnsupportedValue) {
                $this->addToAssertionCount(1);
            }
        }
    }

    /** @return iterable<string, array{class-string}> */
    public static function provideClassesWithHiddenState(): iterable
    {
        yield 'internal class' => [ArrayObject::class];
        yield 'extension class without codec' => [ObjectId::class];
        yield 'private property' => [HiddenState::class];
        yield 'inherited private property' => [InheritedHiddenState::class];
    }

    /** @param class-string $className */
    #[DataProvider('provideClassesWithHiddenState')]
    public function testClassesThatWouldLoseDataAreRejected(string $className): void
    {
        $this->expectException(UnsupportedType::class);
        (new JsonFormat())->codecFor(Type::object($className), new MetadataRegistry());
    }

    public function testDatesAndUuidsUseStringCodecs(): void
    {
        $format = new JsonFormat();

        self::assertEquals(
            new StringDateTimeCodec(),
            $format->codecFor(Type::object(DateTimeImmutable::class), new MetadataRegistry()),
        );
        self::assertEquals(
            new StringUuidCodec(),
            $format->codecFor(Type::object(Uuid::class), new MetadataRegistry()),
        );
    }

    private function createRegistry(): MetadataRegistry
    {
        $registry = new MetadataRegistry();
        $registry->addStore(new StoreMetadata('accounts', Account::class, new JsonFormat()));
        $registry->addStore(new StoreMetadata('mongo_accounts', Account::class, new MongoDBFormat()));
        $registry->addStore(new StoreMetadata('authors', Author::class, new MongoDBFormat()));

        return $registry;
    }
}
