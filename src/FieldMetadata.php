<?php

declare(strict_types=1);

namespace Alcaeus\Metadata;

use ReflectionProperty;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\Type\BuiltinType;
use Symfony\Component\TypeInfo\TypeIdentifier;

class FieldMetadata implements Metadata
{
    // phpcs:disable
    public string $propertyName {
        get => $this->property->name;
    }
    // phpcs:enable

    /** @param Type<mixed> $type */
    public function __construct(
        public readonly ReflectionProperty $property,
        public readonly string $fieldName,
        public readonly Type $type = new BuiltinType(TypeIdentifier::MIXED),
    ) {
    }

    public function getValue(object $object): mixed
    {
        return $this->property->getRawValue($object);
    }

    /** Sets the value without initialising a lazy object */
    public function setValue(object $object, mixed $value): void
    {
        $this->property->setRawValueWithoutLazyInitialization($object, $value);
    }
}
