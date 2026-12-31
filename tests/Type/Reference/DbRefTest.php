<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Tests\Type\Reference;

use Alcaeus\Metadata\CollectionMetadata;
use Alcaeus\Metadata\DocumentMetadataStore;
use Alcaeus\Metadata\Reference\UnresolvableReferenceResolver;
use Alcaeus\Metadata\Type\Reference\DbRef;
use Alcaeus\Metadata\Type\Reference\Reference;
use Alcaeus\Tests\Metadata\Fixtures\Author;
use MongoDB\BSON\Document;
use MongoDB\Exception\UnsupportedValueException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

#[CoversClass(DbRef::class)]
#[CoversClass(Reference::class)]
class DbRefTest extends TestCase
{
    private DbRef $type;

    protected function setUp(): void
    {
        $metadata = (new DocumentMetadataStore())->getMetadata(Author::class);
        $this->type = new DbRef(new CollectionMetadata('authors', $metadata), new UnresolvableReferenceResolver());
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

        $this->expectException(UnsupportedValueException::class);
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

    public function testEncodingOtherObjectsFails(): void
    {
        $this->expectException(UnsupportedValueException::class);
        $this->type->encode(new stdClass());
    }
}
