<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Reference;

use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\MongoDB\MongoDBFormat;
use Alcaeus\Metadata\MongoDB\ObjectCodec;
use Alcaeus\Tests\Metadata\Fixtures\Author;
use Alcaeus\Tests\Metadata\Fixtures\IdentityMapReferenceResolver;
use MongoDB\BSON\Document as BSONDocument;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

use function serialize;
use function unserialize;

/** Tests what a resolver can build on top of this library */
#[CoversClass(ObjectCodec::class)]
class ReferenceResolverTest extends TestCase
{
    private const DOCUMENTS = [
        1 => ['_id' => 1, 'name' => 'Ada', 'mentor' => ['$ref' => 'authors', '$id' => 2]],
        2 => ['_id' => 2, 'name' => 'Grace', 'mentor' => ['$ref' => 'authors', '$id' => 1]],
    ];

    public function testReferencesAreLoadedThroughTheResolver(): void
    {
        $author = $this->decodeAuthor(new IdentityMapReferenceResolver(self::DOCUMENTS));

        self::assertSame('Grace', $author->mentor?->name);
    }

    public function testRootDocumentCanBeRegistered(): void
    {
        $resolver = new IdentityMapReferenceResolver(self::DOCUMENTS);
        $author = $this->decodeAuthor($resolver);

        // Registering after decoding is early enough, as references are only followed once the object is accessed
        $resolver->register('authors', 1, $author);

        self::assertSame($author, $author->mentor?->mentor);
    }

    public function testSerializingCyclicReferencesTerminates(): void
    {
        $author = unserialize(serialize($this->decodeAuthor(new IdentityMapReferenceResolver(self::DOCUMENTS))));

        self::assertInstanceOf(Author::class, $author);
        self::assertSame('Grace', $author->mentor?->name);
        self::assertSame('Ada', $author->mentor->mentor?->name);
    }

    private function decodeAuthor(IdentityMapReferenceResolver $resolver): Author
    {
        $registry = new MetadataRegistry(referenceResolver: $resolver);

        return (new ObjectCodec($registry->getMetadata(Author::class), new MongoDBFormat(), $registry))->decode(BSONDocument::fromPHP(self::DOCUMENTS[1]));
    }
}
