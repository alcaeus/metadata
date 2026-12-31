<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Tests\Reference;

use Alcaeus\Metadata\CollectionMetadata;
use Alcaeus\Metadata\DocumentMetadataStore;
use Alcaeus\Metadata\Exception\Reference\ReferencedDocumentNotFound;
use Alcaeus\Metadata\Exception\Reference\ReferenceNotResolvable;
use Alcaeus\Metadata\Reference\ReferenceRegistry;
use Alcaeus\Metadata\Reference\ReferenceResolver;
use Alcaeus\Metadata\Type\Document;
use Alcaeus\Tests\Metadata\Fixtures\Author;
use Alcaeus\Tests\Metadata\Fixtures\Post;
use MongoDB\BSON\Document as BSONDocument;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use WeakReference;

use function serialize;
use function unserialize;

#[CoversClass(ReferenceRegistry::class)]
#[CoversClass(ReferenceNotResolvable::class)]
#[CoversClass(ReferencedDocumentNotFound::class)]
class ReferenceRegistryTest extends TestCase
{
    public function testReferencedObjectIsLoadedOnAccess(): void
    {
        $post = $this->decodePost($this->createStore([1 => ['_id' => 1, 'name' => 'Ada']]), ['author' => 1]);

        self::assertSame(1, $post->author->id);
        self::assertSame('Ada', $post->author->name);
    }

    public function testAccessWithoutResolverFails(): void
    {
        $post = $this->decodePost(new DocumentMetadataStore(), ['author' => 1]);

        self::assertSame(1, $post->author->id);

        $this->expectException(ReferenceNotResolvable::class);
        $post->author->name;
    }

    public function testMissingDocumentFailsAndCanBeRetried(): void
    {
        $post = $this->decodePost($this->createStore([]), ['author' => 1]);

        for ($i = 0; $i < 2; $i++) {
            try {
                $post->author->name;
                self::fail('Expected an exception');
            } catch (ReferencedDocumentNotFound $e) {
                self::assertStringContainsString('"authors"', $e->getMessage());
            }
        }
    }

    public function testSameReferenceYieldsSameObject(): void
    {
        $post = $this->decodePost(new DocumentMetadataStore(), [
            'author' => 1,
            'reviewers' => [1, 2],
            'approver' => ['$ref' => 'admins', '$id' => 1],
        ]);

        self::assertSame($post->author, $post->reviewers[0]);
        self::assertNotSame($post->author, $post->reviewers[1]);
        // Same class and identifier, but a different collection
        self::assertNotSame($post->author, $post->approver);
    }

    public function testObjectsAreNotKeptAlive(): void
    {
        $store = new DocumentMetadataStore();
        $collection = new CollectionMetadata('authors', $store->getMetadata(Author::class));

        $reference = WeakReference::create($store->references->getReference($collection, 1));

        self::assertNull($reference->get());
        self::assertSame(1, $store->references->getReference($collection, 1)->id);
    }

    public function testSerializingCyclicReferencesTerminates(): void
    {
        $store = $this->createStore([
            1 => ['_id' => 1, 'name' => 'Ada', 'mentor' => ['$ref' => 'authors', '$id' => 2]],
            2 => ['_id' => 2, 'name' => 'Grace', 'mentor' => ['$ref' => 'authors', '$id' => 1]],
        ]);
        $post = $this->decodePost($store, ['author' => 1]);

        $author = unserialize(serialize($post->author));

        self::assertSame('Grace', $author->mentor?->name);
        self::assertSame('Ada', $author->mentor->mentor?->name);
    }

    /** @param array<int, array<string, mixed>> $documents */
    private function createStore(array $documents): DocumentMetadataStore
    {
        $resolver = new class ($documents) implements ReferenceResolver {
            /** @param array<int, array<string, mixed>> $documents */
            public function __construct(private readonly array $documents)
            {
            }

            /** @param CollectionMetadata<object> $collection */
            public function resolve(CollectionMetadata $collection, mixed $identifier): ?BSONDocument
            {
                return isset($this->documents[$identifier]) ? BSONDocument::fromPHP($this->documents[$identifier]) : null;
            }
        };

        return new DocumentMetadataStore(referenceResolver: $resolver);
    }

    /** @param array<string, mixed> $data */
    private function decodePost(DocumentMetadataStore $store, array $data): Post
    {
        return (new Document($store->getMetadata(Post::class)))->decode(BSONDocument::fromPHP(['_id' => 1] + $data));
    }
}
