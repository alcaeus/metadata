<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Tests\Reference;

use Alcaeus\Metadata\CollectionMetadata;
use Alcaeus\Metadata\DocumentMetadataStore;
use Alcaeus\Metadata\Reference\DatabaseReferenceResolver;
use Alcaeus\Tests\Metadata\Fixtures\Author;
use MongoDB\BSON\Document;
use MongoDB\Collection;
use MongoDB\Database;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(DatabaseReferenceResolver::class)]
class DatabaseReferenceResolverTest extends TestCase
{
    public function testDocumentIsFetchedByIdentifier(): void
    {
        $document = Document::fromPHP(['_id' => 1]);

        $collection = $this->createMock(Collection::class);
        $collection->expects(self::once())
            ->method('findOne')
            ->with(['_id' => 1], ['typeMap' => ['root' => 'bson']])
            ->willReturn($document);

        $database = $this->createMock(Database::class);
        $database->expects(self::once())
            ->method('selectCollection')
            ->with('authors')
            ->willReturn($collection);

        $metadata = (new DocumentMetadataStore())->getMetadata(Author::class);

        self::assertSame(
            $document,
            (new DatabaseReferenceResolver($database))->resolve(new CollectionMetadata('authors', $metadata), 1),
        );
    }
}
