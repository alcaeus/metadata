<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Tests;

use Alcaeus\Metadata\FieldMetadata;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\TypeInfo\Type;

#[CoversClass(FieldMetadata::class)]
class FieldMetadataTest extends TestCase
{
    public function testConstructorWithoutType(): void
    {
        $reflectionProperty = new ReflectionProperty($this->getTestObject(), 'testProperty');
        $fieldMetadata = new FieldMetadata(
            $reflectionProperty,
            'test_field',
        );

        self::assertSame($reflectionProperty, $fieldMetadata->property);
        self::assertSame('test_field', $fieldMetadata->fieldName);
        self::assertEquals(Type::mixed(), $fieldMetadata->type);
    }

    public function testPropertyNameGetter(): void
    {
        $fieldMetadata = new FieldMetadata(
            new ReflectionProperty($this->getTestObject(), 'testProperty'),
            'test_field',
        );

        self::assertSame('testProperty', $fieldMetadata->propertyName);
    }

    public function testGetValueReturnsPropertyValue(): void
    {
        $testObject = $this->getTestObject();
        $testObject->testProperty = 'test value';

        $fieldMetadata = new FieldMetadata(
            new ReflectionProperty($testObject, 'testProperty'),
            'test_field',
        );

        $result = $fieldMetadata->getValue($testObject);

        self::assertSame('test value', $result);
    }

    public function testSetValueSetsPropertyValue(): void
    {
        $testObject = $this->getTestObject();

        $fieldMetadata = new FieldMetadata(
            new ReflectionProperty($testObject, 'testProperty'),
            'test_field',
        );

        $fieldMetadata->setValue($testObject, 'new value');

        self::assertSame('new value', $testObject->testProperty);
    }

    public function testWithPrivateProperty(): void
    {
        $testObject = $this->getTestObjectWithPrivateProperty();
        $testObject->setPrivateProperty('private value');

        $fieldMetadata = new FieldMetadata(
            new ReflectionProperty($testObject, 'privateProperty'),
            'private_field',
        );

        // Test getting private property value
        $result = $fieldMetadata->getValue($testObject);
        self::assertSame('private value', $result);

        // Test setting private property value
        $fieldMetadata->setValue($testObject, 'new private value');
        self::assertSame('new private value', $testObject->getPrivateProperty());
    }

    private function getTestObject(): object
    {
        return new class {
            public mixed $testProperty = null;
        };
    }

    private function getTestObjectWithPrivateProperty(): object
    {
        return new class {
            private string $privateProperty = '';

            public function setPrivateProperty(string $value): void
            {
                $this->privateProperty = $value;
            }

            public function getPrivateProperty(): string
            {
                return $this->privateProperty;
            }
        };
    }
}
