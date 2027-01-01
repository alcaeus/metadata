<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Tests;

use Alcaeus\Metadata\FieldMetadata;
use Alcaeus\Metadata\Metadata;
use Alcaeus\Metadata\ObjectMetadata;
use Alcaeus\Metadata\Type\Raw;
use Alcaeus\Metadata\Type\Type;
use Alcaeus\Tests\Metadata\Fixtures\TestDocumentA;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;
use stdClass;

use function array_keys;

#[CoversClass(ObjectMetadata::class)]
class ObjectMetadataTest extends TestCase
{
    private ReflectionClass $reflectionClass;
    private FieldMetadata $identifierField;
    private FieldMetadata $nameField;
    private FieldMetadata $notesField;

    protected function setUp(): void
    {
        $this->reflectionClass = new ReflectionClass(TestDocumentA::class);

        // Create identifier field metadata
        $idProperty = new ReflectionProperty(TestDocumentA::class, 'id');
        $this->identifierField = new FieldMetadata($idProperty, '_id');

        // Create name field metadata
        $nameProperty = new ReflectionProperty(TestDocumentA::class, 'name');
        $this->nameField = new FieldMetadata($nameProperty, 'fullName');

        // Create notes field metadata
        $notesProperty = new ReflectionProperty(TestDocumentA::class, 'notes');
        $this->notesField = new FieldMetadata($notesProperty, 'notes');
    }

    public function testConstructorSetsPropertiesCorrectly(): void
    {
        $fields = [
            'id' => $this->identifierField,
            'name' => $this->nameField,
            'notes' => $this->notesField,
        ];

        $objectMetadata = new ObjectMetadata(
            $this->reflectionClass,
            $this->identifierField,
            $fields,
        );

        self::assertSame($this->reflectionClass, $objectMetadata->class);
        self::assertSame($this->identifierField, $objectMetadata->identifier);
        self::assertSame($fields, $objectMetadata->fields);
    }

    public function testClassNameGetter(): void
    {
        $fields = ['id' => $this->identifierField];

        $objectMetadata = new ObjectMetadata(
            $this->reflectionClass,
            $this->identifierField,
            $fields,
        );

        self::assertSame(TestDocumentA::class, $objectMetadata->className);
    }

    public function testWithEmptyFieldsArray(): void
    {
        $fields = [];

        $objectMetadata = new ObjectMetadata(
            $this->reflectionClass,
            $this->identifierField,
            $fields,
        );

        self::assertSame($this->reflectionClass, $objectMetadata->class);
        self::assertSame($this->identifierField, $objectMetadata->identifier);
        self::assertSame([], $objectMetadata->fields);
    }

    public function testWithSingleField(): void
    {
        $fields = ['id' => $this->identifierField];

        $objectMetadata = new ObjectMetadata(
            $this->reflectionClass,
            $this->identifierField,
            $fields,
        );

        self::assertCount(1, $objectMetadata->fields);
        self::assertArrayHasKey('id', $objectMetadata->fields);
        self::assertSame($this->identifierField, $objectMetadata->fields['id']);
    }

    public function testWithMultipleFields(): void
    {
        $fields = [
            'id' => $this->identifierField,
            'name' => $this->nameField,
            'notes' => $this->notesField,
        ];

        $objectMetadata = new ObjectMetadata(
            $this->reflectionClass,
            $this->identifierField,
            $fields,
        );

        self::assertCount(3, $objectMetadata->fields);
        self::assertArrayHasKey('id', $objectMetadata->fields);
        self::assertArrayHasKey('name', $objectMetadata->fields);
        self::assertArrayHasKey('notes', $objectMetadata->fields);

        self::assertSame($this->identifierField, $objectMetadata->fields['id']);
        self::assertSame($this->nameField, $objectMetadata->fields['name']);
        self::assertSame($this->notesField, $objectMetadata->fields['notes']);
    }

    public function testIdentifierIsIncludedInFields(): void
    {
        // Common pattern: identifier field is also included in the fields array
        $fields = [
            'id' => $this->identifierField,
            'name' => $this->nameField,
        ];

        $objectMetadata = new ObjectMetadata(
            $this->reflectionClass,
            $this->identifierField,
            $fields,
        );

        // Identifier should be accessible both ways
        self::assertSame($this->identifierField, $objectMetadata->identifier);
        self::assertSame($this->identifierField, $objectMetadata->fields['id']);

        // They should be the same object reference
        self::assertTrue($objectMetadata->identifier === $objectMetadata->fields['id']);
    }

    public function testIdentifierNotInFieldsArray(): void
    {
        // Edge case: identifier field is not included in the fields array
        $fields = [
            'name' => $this->nameField,
            'notes' => $this->notesField,
        ];

        $objectMetadata = new ObjectMetadata(
            $this->reflectionClass,
            $this->identifierField,
            $fields,
        );

        self::assertSame($this->identifierField, $objectMetadata->identifier);
        self::assertCount(2, $objectMetadata->fields);
        self::assertArrayNotHasKey('id', $objectMetadata->fields);
    }

    public function testWithFieldsHavingTypes(): void
    {
        $stubType = $this->createStub(Type::class);

        // Create field with a type
        $typedProperty = new ReflectionProperty(TestDocumentA::class, 'name');
        $typedField = new FieldMetadata($typedProperty, 'fullName', $stubType);

        $fields = [
            'id' => $this->identifierField,
            'name' => $typedField,
        ];

        $objectMetadata = new ObjectMetadata(
            $this->reflectionClass,
            $this->identifierField,
            $fields,
        );

        self::assertSame($stubType, $objectMetadata->fields['name']->type);
        self::assertInstanceOf(Raw::class, $objectMetadata->fields['id']->type);
    }

    public function testWithDifferentClassTypes(): void
    {
        // Test with different reflection classes
        $stringClass = new ReflectionClass(stdClass::class);
        $fields = ['id' => $this->identifierField];

        $objectMetadata = new ObjectMetadata(
            $stringClass,
            $this->identifierField,
            $fields,
        );

        self::assertSame(stdClass::class, $objectMetadata->className);
        self::assertSame($stringClass, $objectMetadata->class);
    }

    public function testFieldsArrayPreservesOrder(): void
    {
        $fields = [
            'name' => $this->nameField,
            'id' => $this->identifierField,
            'notes' => $this->notesField,
        ];

        $objectMetadata = new ObjectMetadata(
            $this->reflectionClass,
            $this->identifierField,
            $fields,
        );

        $fieldKeys = array_keys($objectMetadata->fields);
        self::assertSame(['name', 'id', 'notes'], $fieldKeys);
    }

    public function testFieldsArrayCanBeAssociative(): void
    {
        // Test that fields can have different keys than property names
        $fields = [
            'identifier' => $this->identifierField,  // key != property name
            'full_name' => $this->nameField,         // key != property name
            'notes' => $this->notesField,            // key != property name
        ];

        $objectMetadata = new ObjectMetadata(
            $this->reflectionClass,
            $this->identifierField,
            $fields,
        );

        self::assertArrayHasKey('identifier', $objectMetadata->fields);
        self::assertArrayHasKey('full_name', $objectMetadata->fields);
        self::assertArrayHasKey('notes', $objectMetadata->fields);

        // But the property names should still be correct
        self::assertSame('id', $objectMetadata->fields['identifier']->propertyName);
        self::assertSame('name', $objectMetadata->fields['full_name']->propertyName);
        self::assertSame('notes', $objectMetadata->fields['notes']->propertyName);
    }

    public function testReadonlyProperties(): void
    {
        $objectMetadata = new ObjectMetadata(
            $this->reflectionClass,
            $this->identifierField,
            ['id' => $this->identifierField],
        );

        // Test that readonly properties work correctly
        self::assertSame($this->reflectionClass, $objectMetadata->class);
        self::assertSame($this->identifierField, $objectMetadata->identifier);

        // Properties should be readonly - attempting to modify would cause a PHP error
        // We can't test this directly in PHPUnit without causing fatal errors
        $reflection = new ReflectionClass($objectMetadata);
        $classProperty = $reflection->getProperty('class');
        $identifierProperty = $reflection->getProperty('identifier');
        $fieldsProperty = $reflection->getProperty('fields');

        self::assertTrue($classProperty->isReadOnly());
        self::assertTrue($identifierProperty->isReadOnly());
        self::assertTrue($fieldsProperty->isReadOnly());
    }

    public function testImplementsMetadataInterface(): void
    {
        $objectMetadata = new ObjectMetadata(
            $this->reflectionClass,
            $this->identifierField,
            [],
        );

        self::assertInstanceOf(Metadata::class, $objectMetadata);
    }
}
