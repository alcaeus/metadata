<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Loader;

use Alcaeus\Metadata\Exception\Loader\UnmappedClass;
use Alcaeus\Metadata\FieldMetadata;
use Alcaeus\Metadata\Loader\AttributeLoader;
use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\ObjectMetadata;
use Alcaeus\Tests\Metadata\Fixtures\TestDocumentA;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AttributeLoader::class)]
#[CoversClass(UnmappedClass::class)]
class AttributeLoaderTest extends TestCase
{
    private AttributeLoader $loader;
    private MetadataRegistry $registry;

    protected function setUp(): void
    {
        $this->loader = new AttributeLoader();
        $this->registry = new MetadataRegistry($this->loader);
    }

    public function testLoadMetadataForUnmappedClass(): void
    {
        $this->expectExceptionObject(new UnmappedClass(self::class));

        $this->loader->load(self::class, $this->registry);
    }

    public function testLoadMetadata(): void
    {
        $metadata = $this->loader->load(TestDocumentA::class, $this->registry);

        self::assertInstanceOf(ObjectMetadata::class, $metadata);
        self::assertSame(TestDocumentA::class, $metadata->className);

        self::assertInstanceOf(FieldMetadata::class, $metadata->identifier);
        self::assertSame('id', $metadata->identifier->propertyName);
        self::assertSame('_id', $metadata->identifier->fieldName);

        self::assertCount(3, $metadata->fields);

        self::assertSame($metadata->identifier, $metadata->fields['id']);

        self::assertInstanceOf(FieldMetadata::class, $metadata->fields['name']);
        self::assertSame('name', $metadata->fields['name']->propertyName);
        self::assertSame('fullName', $metadata->fields['name']->fieldName);

        self::assertInstanceOf(FieldMetadata::class, $metadata->fields['notes']);
        self::assertSame('notes', $metadata->fields['notes']->propertyName);
        self::assertSame('notes', $metadata->fields['notes']->fieldName);
    }

    public function testIsMapped(): void
    {
        self::assertTrue($this->loader->isMapped(TestDocumentA::class));
        self::assertFalse($this->loader->isMapped(self::class));
    }
}
