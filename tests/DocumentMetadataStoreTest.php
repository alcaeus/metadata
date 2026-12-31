<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Tests;

use Alcaeus\Graph\Edge;
use Alcaeus\Graph\Graph;
use Alcaeus\Metadata\DocumentMetadata;
use Alcaeus\Metadata\DocumentMetadataStore;
use Alcaeus\Metadata\Exception\Loader\UnmappedClass;
use Alcaeus\Metadata\Type\Document;
use Alcaeus\Metadata\Type\Nullable;
use Alcaeus\Tests\Metadata\Fixtures\CycleA;
use Alcaeus\Tests\Metadata\Fixtures\CycleB;
use Alcaeus\Tests\Metadata\Fixtures\DocumentWithoutId;
use Alcaeus\Tests\Metadata\Fixtures\SelfReferencing;
use MongoDB\BSON\Document as BSONDocument;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;
use RuntimeException;
use stdClass;

use function array_map;

#[CoversClass(DocumentMetadataStore::class)]
class DocumentMetadataStoreTest extends TestCase
{
    public function testMetadataIsLoadedLazily(): void
    {
        $metadata = (new DocumentMetadataStore())->getMetadata(SelfReferencing::class);
        $reflector = new ReflectionClass(DocumentMetadata::class);

        self::assertSame(SelfReferencing::class, $metadata->className);
        self::assertTrue($reflector->isUninitializedLazyObject($metadata));

        self::assertArrayHasKey('parent', $metadata->fields);
        self::assertFalse($reflector->isUninitializedLazyObject($metadata));
    }

    public function testSelfReferencingClass(): void
    {
        $store = new DocumentMetadataStore();
        $metadata = $store->getMetadata(SelfReferencing::class);

        $type = $metadata->fields['parent']->type;
        self::assertInstanceOf(Nullable::class, $type);
        self::assertInstanceOf(Document::class, $type->type);
        self::assertSame($metadata, $type->type->metadata);

        $object = (new Document($metadata))->decode(BSONDocument::fromPHP([
            '_id' => 1,
            'parent' => ['_id' => 2],
        ]));
        self::assertSame(2, $object->parent?->id);
    }

    public function testCyclicClassesAreConnectedOnceLoaded(): void
    {
        $store = new DocumentMetadataStore();

        self::assertArrayHasKey('b', $store->getMetadata(CycleA::class)->fields);
        self::assertSame([CycleB::class, CycleB::class], $this->getLinkedClasses($store, CycleA::class));
        self::assertSame([], $this->getLinkedClasses($store, CycleB::class));

        self::assertArrayHasKey('a', $store->getMetadata(CycleB::class)->fields);
        self::assertSame([CycleA::class], $this->getLinkedClasses($store, CycleB::class));
    }

    public function testUnmappedClass(): void
    {
        $store = new DocumentMetadataStore();

        self::assertNull($store->tryGetMetadata(stdClass::class));
        self::assertFalse($store->hasMetadata(stdClass::class));

        $this->expectException(UnmappedClass::class);
        $store->getMetadata(stdClass::class);
    }

    public function testMappingErrorsAreThrownOnEveryAccess(): void
    {
        $metadata = (new DocumentMetadataStore())->getMetadata(DocumentWithoutId::class);

        for ($i = 0; $i < 2; $i++) {
            try {
                $metadata->fields;
                self::fail('Expected an exception');
            } catch (RuntimeException $e) {
                self::assertStringContainsString('No identifier defined', $e->getMessage());
            }
        }
    }

    /** @return list<string> */
    private function getLinkedClasses(DocumentMetadataStore $store, string $className): array
    {
        $graph = (new ReflectionProperty($store, 'graph'))->getValue($store);
        self::assertInstanceOf(Graph::class, $graph);

        return array_map(
            static fn (Edge $edge): string => $edge->to->id,
            $graph->getOutgoingEdges($graph->getNode($className)),
        );
    }
}
