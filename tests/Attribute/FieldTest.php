<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Attribute;

use Alcaeus\Metadata\Attribute\Field;
use Alcaeus\Metadata\FieldMetadata;
use Alcaeus\Tests\Metadata\Attribute\Fixtures\TestDocument;
use DateTime;
use DateTimeImmutable;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\TypeInfo\Type;

#[CoversClass(Field::class)]
class FieldTest extends TestCase
{
    public function testBasicField(): void
    {
        $metadata = (new Field())->createMetadata(new ReflectionProperty(TestDocument::class, 'field'));

        self::assertInstanceOf(FieldMetadata::class, $metadata);
        self::assertSame('field', $metadata->propertyName);
        self::assertSame('field', $metadata->fieldName);
        self::assertEquals(Type::string(), $metadata->type);
    }

    public function testFieldWithDifferentFieldName(): void
    {
        $reflectionProperty = new ReflectionProperty(TestDocument::class, 'renamedField');
        $metadata = (new Field(fieldName: 'custom_name'))->createMetadata($reflectionProperty);

        self::assertSame('renamedField', $metadata->propertyName);
        self::assertSame('custom_name', $metadata->fieldName);
    }

    #[DataProvider('provideExplicitTypes')]
    public function testFieldWithExplicitType(Type $expected, Type|string $type): void
    {
        $metadata = (new Field(type: $type))->createMetadata(new ReflectionProperty(TestDocument::class, 'field'));

        self::assertEquals($expected, $metadata->type);
    }

    public static function provideExplicitTypes(): Generator
    {
        yield 'type' => [Type::int(), Type::int()];
        yield 'string' => [Type::list(Type::string()), 'list<string>'];
        yield 'class name' => [Type::nullable(Type::object(TestDocument::class)), 'TestDocument|null'];
    }

    #[DataProvider('provideProperties')]
    public function testTypeOfProperty(string $property, Type $expected): void
    {
        $metadata = (new Field())->createMetadata(new ReflectionProperty(TestDocument::class, $property));

        self::assertEquals($expected, $metadata->type);
    }

    public static function provideProperties(): Generator
    {
        yield 'date' => ['guessedDateTimeField', Type::object(DateTime::class)];
        yield 'nullable date' => ['nullableDateTimeField', Type::nullable(Type::object(DateTime::class))];
        yield 'union' => ['unionTypedField', Type::union(Type::object(DateTime::class), Type::object(DateTimeImmutable::class))];
        yield 'array' => ['arrayFieldWithoutPHPDoc', Type::array()];
        yield 'list' => ['arrayFieldWithPHPDocAsListOfStrings', Type::list(Type::string())];
    }
}
