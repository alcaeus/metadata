<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Tests\Attribute;

use Alcaeus\Metadata\Attribute\DbReference;
use Alcaeus\Metadata\Attribute\IdReference;
use Alcaeus\Metadata\Attribute\Reference;
use Alcaeus\Metadata\DocumentMetadataStore;
use Alcaeus\Metadata\Type\Hash;
use Alcaeus\Metadata\Type\Nullable;
use Alcaeus\Metadata\Type\PackedArray;
use Alcaeus\Metadata\Type\Reference\DbRef;
use Alcaeus\Metadata\Type\Reference\Id;
use Alcaeus\Metadata\Type\Type;
use Alcaeus\Tests\Metadata\Fixtures\Author;
use Alcaeus\Tests\Metadata\Fixtures\ObjectCollectionReference;
use Alcaeus\Tests\Metadata\Fixtures\Post;
use Alcaeus\Tests\Metadata\Fixtures\ScalarReference;
use Alcaeus\Tests\Metadata\Fixtures\UnionReference;
use Alcaeus\Tests\Metadata\Fixtures\UnmappedReference;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Reference::class)]
#[CoversClass(IdReference::class)]
#[CoversClass(DbReference::class)]
class ReferenceTest extends TestCase
{
    public function testReferenceTypesFollowThePropertyType(): void
    {
        $fields = (new DocumentMetadataStore())->getMetadata(Post::class)->fields;

        $author = $fields['author']->type;
        self::assertInstanceOf(Id::class, $author);
        self::assertSame(Author::class, $author->metadata->className);
        self::assertSame('authors', $author->collection->collectionName);

        self::assertSame('approvedBy', $fields['approver']->fieldName);
        self::assertInstanceOf(DbRef::class, $this->unwrap($fields['approver']->type, Nullable::class));
        self::assertInstanceOf(Id::class, $this->unwrap($fields['reviewers']->type, PackedArray::class));

        $roles = $this->unwrap($this->unwrap($fields['roles']->type, Nullable::class), Hash::class);
        self::assertInstanceOf(DbRef::class, $this->unwrap($roles, Nullable::class));
    }

    /** @param class-string $className */
    #[DataProvider('provideInvalidReferences')]
    public function testUnsupportedPropertyTypes(string $className): void
    {
        $metadata = (new DocumentMetadataStore())->getMetadata($className);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('can be referenced');

        $metadata->fields;
    }

    /** @return iterable<string, array{class-string}> */
    public static function provideInvalidReferences(): iterable
    {
        yield 'scalar' => [ScalarReference::class];
        yield 'unmapped class' => [UnmappedReference::class];
        yield 'union' => [UnionReference::class];
        yield 'collection object' => [ObjectCollectionReference::class];
    }

    /**
     * @param Type<*, *> $type
     * @param class-string<Nullable|PackedArray|Hash> $wrapper
     *
     * @return Type<*, *>
     */
    private function unwrap(Type $type, string $wrapper): Type
    {
        self::assertInstanceOf($wrapper, $type);

        return $type->getWrappedTypes()[0];
    }
}
