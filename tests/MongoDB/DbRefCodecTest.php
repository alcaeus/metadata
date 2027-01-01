<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\MongoDB;

use Alcaeus\Metadata\Codec\Codec;
use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;
use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\MongoDB\DbRefCodec;
use Alcaeus\Metadata\MongoDB\DbReferenceType;
use Alcaeus\Metadata\MongoDB\MongoDBFormat;
use Alcaeus\Metadata\StoreMetadata;
use Alcaeus\Tests\Metadata\Fixtures\Author;
use MongoDB\BSON\Document;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

#[CoversClass(DbRefCodec::class)]
#[CoversClass(MongoDBFormat::class)]
#[CoversClass(UnsupportedValue::class)]
class DbRefCodecTest extends TestCase
{
    private Codec $type;

    protected function setUp(): void
    {
        $registry = new MetadataRegistry();
        $registry->addStore(new StoreMetadata('authors', Author::class, new MongoDBFormat()));

        $this->type = (new MongoDBFormat())->codecFor(new DbReferenceType(Author::class, 'authors'), $registry);
        self::assertInstanceOf(DbRefCodec::class, $this->type);
    }

    public function testRoundTrip(): void
    {
        $dbRef = Document::fromPHP(['$ref' => 'authors', '$id' => 5]);

        $author = $this->type->decode($dbRef);

        self::assertInstanceOf(Author::class, $author);
        self::assertSame(5, $author->id);
        self::assertEquals($dbRef, $this->type->encode($author));
    }

    public function testAdditionalFieldsAreIgnored(): void
    {
        self::assertTrue($this->type->canDecode(Document::fromPHP(['$ref' => 'authors', '$id' => 5, 'name' => 'x'])));
    }

    #[DataProvider('provideInvalidValues')]
    public function testInvalidValues(mixed $value): void
    {
        self::assertFalse($this->type->canDecode($value));

        $this->expectException(UnsupportedValue::class);
        $this->type->decode($value);
    }

    /** @return iterable<string, array{mixed}> */
    public static function provideInvalidValues(): iterable
    {
        yield 'identifier only' => [5];
        yield 'no $ref' => [Document::fromPHP(['$id' => 5])];
        yield 'other collection' => [Document::fromPHP(['$ref' => 'admins', '$id' => 5])];
        yield 'no $id' => [Document::fromPHP(['$ref' => 'authors'])];
        yield 'other database' => [Document::fromPHP(['$ref' => 'authors', '$id' => 5, '$db' => 'other'])];
        yield 'invalid identifier' => [Document::fromPHP(['$ref' => 'authors', '$id' => 'five'])];
    }

    public function testOnlyObjectsOfTheReferencedClassCanBeEncoded(): void
    {
        self::assertTrue($this->type->canEncode(new Author()));
        self::assertFalse($this->type->canEncode(new stdClass()));
    }

    public function testEncodingOtherObjectsFails(): void
    {
        $this->expectException(UnsupportedValue::class);
        $this->type->encode(new stdClass());
    }
}
