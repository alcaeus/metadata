<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Attribute;

use Alcaeus\Metadata\Attribute\MappedObject;
use Alcaeus\Metadata\FieldMetadata;
use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Tests\Metadata\Attribute\Fixtures\DocumentWithOnlyIdentifier;
use Alcaeus\Tests\Metadata\Attribute\Fixtures\DocumentWithoutIdentifier;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use RuntimeException;

use function sprintf;

#[CoversClass(MappedObject::class)]
class MappedObjectTest extends TestCase
{
    private MetadataRegistry $registry;

    protected function setUp(): void
    {
        $this->registry = new MetadataRegistry();
    }

    public function testLoadDocumentWithoutIdentifier(): void
    {
        $reflectionClass = new ReflectionClass(DocumentWithoutIdentifier::class);
        $attribute = $reflectionClass->getAttributes(MappedObject::class)[0]->newInstance();
        self::assertInstanceOf(MappedObject::class, $attribute);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(sprintf('No identifier defined for mapped class "%s"', DocumentWithoutIdentifier::class));

        $attribute->createMetadata($reflectionClass, $this->registry);
    }

    public function testLoadDocumentWithOnlyIdentifier(): void
    {
        $reflectionClass = new ReflectionClass(DocumentWithOnlyIdentifier::class);
        $attribute = $reflectionClass->getAttributes(MappedObject::class)[0]->newInstance();
        self::assertInstanceOf(MappedObject::class, $attribute);

        $metadata = $attribute->createMetadata($reflectionClass, $this->registry);

        self::assertInstanceOf(FieldMetadata::class, $metadata->identifier);
        self::assertSame('id', $metadata->identifier->propertyName);

        self::assertCount(1, $metadata->fields);
        self::assertSame($metadata->identifier, $metadata->fields['id']);
    }
}
