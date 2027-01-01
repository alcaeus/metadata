<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Tests;

use Alcaeus\Graph\Edge;
use Alcaeus\Graph\Graph;
use Alcaeus\Metadata\Exception\Loader\UnmappedClass;
use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\MongoDB\MongoDBFormat;
use Alcaeus\Metadata\MongoDB\ObjectCodec;
use Alcaeus\Metadata\ObjectMetadata;
use Alcaeus\Tests\Metadata\Fixtures\CycleA;
use Alcaeus\Tests\Metadata\Fixtures\CycleB;
use Alcaeus\Tests\Metadata\Fixtures\ScalarReference;
use Alcaeus\Tests\Metadata\Fixtures\SelfReferencing;
use Alcaeus\Tests\Metadata\Fixtures\UnmappedObjectField;
use InvalidArgumentException;
use MongoDB\BSON\Document as BSONDocument;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;
use stdClass;
use Symfony\Component\TypeInfo\Type;

use function array_map;

#[CoversClass(MetadataRegistry::class)]
class MetadataRegistryTest extends TestCase
{
    public function testMetadataIsLoadedLazily(): void
    {
        $metadata = (new MetadataRegistry())->getMetadata(SelfReferencing::class);
        $reflector = new ReflectionClass(ObjectMetadata::class);

        self::assertSame(SelfReferencing::class, $metadata->className);
        self::assertTrue($reflector->isUninitializedLazyObject($metadata));

        self::assertArrayHasKey('parent', $metadata->fields);
        self::assertFalse($reflector->isUninitializedLazyObject($metadata));
    }

    public function testOnlyMappedClassesAreLinked(): void
    {
        $registry = new MetadataRegistry();

        self::assertArrayHasKey('at', $registry->getMetadata(UnmappedObjectField::class)->fields);
        self::assertSame([], $this->getLinkedClasses($registry, UnmappedObjectField::class));
    }

    public function testSelfReferencingClass(): void
    {
        $registry = new MetadataRegistry();
        $metadata = $registry->getMetadata(SelfReferencing::class);

        $type = $metadata->fields['parent']->type;
        self::assertEquals(Type::nullable(Type::object(SelfReferencing::class)), $type);

        $object = (new ObjectCodec($metadata, new MongoDBFormat(), $registry))->decode(BSONDocument::fromPHP([
            '_id' => 1,
            'parent' => ['_id' => 2],
        ]));
        self::assertSame(2, $object->parent?->id);
    }

    public function testCyclicClassesAreConnectedOnceLoaded(): void
    {
        $registry = new MetadataRegistry();

        self::assertArrayHasKey('b', $registry->getMetadata(CycleA::class)->fields);
        self::assertSame([CycleB::class, CycleB::class], $this->getLinkedClasses($registry, CycleA::class));
        self::assertSame([], $this->getLinkedClasses($registry, CycleB::class));

        self::assertArrayHasKey('a', $registry->getMetadata(CycleB::class)->fields);
        self::assertSame([CycleA::class], $this->getLinkedClasses($registry, CycleB::class));
    }

    public function testUnmappedClass(): void
    {
        $registry = new MetadataRegistry();

        self::assertNull($registry->tryGetMetadata(stdClass::class));
        self::assertFalse($registry->hasMetadata(stdClass::class));

        $this->expectException(UnmappedClass::class);
        $registry->getMetadata(stdClass::class);
    }

    public function testMappingErrorsAreThrownOnEveryAccess(): void
    {
        $metadata = (new MetadataRegistry())->getMetadata(ScalarReference::class);

        for ($i = 0; $i < 2; $i++) {
            try {
                $metadata->fields;
                self::fail('Expected an exception');
            } catch (InvalidArgumentException $e) {
                self::assertStringContainsString('can be referenced', $e->getMessage());
            }
        }
    }

    /** @return list<string> */
    private function getLinkedClasses(MetadataRegistry $registry, string $className): array
    {
        $graph = (new ReflectionProperty($registry, 'graph'))->getValue($registry);
        self::assertInstanceOf(Graph::class, $graph);

        return array_map(
            static fn (Edge $edge): string => $edge->to->id,
            $graph->getOutgoingEdges($graph->getNode($className)),
        );
    }
}
