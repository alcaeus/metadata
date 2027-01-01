<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Attribute;

use Alcaeus\Metadata\Attribute\Id;
use Alcaeus\Metadata\FieldMetadata;
use Alcaeus\Tests\Metadata\Attribute\Fixtures\TestDocument;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\TypeInfo\Type;

#[CoversClass(Id::class)]
class IdTest extends TestCase
{
    public function testIdMapping(): void
    {
        $metadata = (new Id())->createMetadata(new ReflectionProperty(TestDocument::class, 'field'));

        self::assertInstanceOf(FieldMetadata::class, $metadata);
        self::assertSame('field', $metadata->propertyName);
        self::assertSame('field', $metadata->fieldName);
        self::assertEquals(Type::string(), $metadata->type);
    }

    public function testIdFieldWithExplicitType(): void
    {
        $metadata = (new Id('int'))->createMetadata(new ReflectionProperty(TestDocument::class, 'field'));

        self::assertEquals(Type::int(), $metadata->type);
    }
}
