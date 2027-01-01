<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Attribute;

use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\ObjectMetadata;
use Attribute;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionProperty;
use RuntimeException;

use function assert;
use function sprintf;

#[Attribute(Attribute::TARGET_CLASS)]
final class MappedObject
{
    /**
     * @param ReflectionClass<T> $reflectionClass
     *
     * @return ObjectMetadata<T>
     *
     * @template T of object
     */
    public function createMetadata(ReflectionClass $reflectionClass, MetadataRegistry $registry): ObjectMetadata
    {
        $identifier = null;
        $fields = [];

        foreach ($reflectionClass->getProperties() as $reflectionProperty) {
            if ($this->isExcludedProperty($reflectionProperty)) {
                continue;
            }

            $attributes = $reflectionProperty->getAttributes(
                Field::class,
                ReflectionAttribute::IS_INSTANCEOF,
            );
            if (! $attributes) {
                continue;
            }

            $fieldAttribute = $attributes[0]->newInstance();
            assert($fieldAttribute instanceof Field);

            $fields[$reflectionProperty->name] = $fieldAttribute instanceof Reference
                ? $fieldAttribute->createReferenceMetadata($reflectionProperty, $registry)
                : $fieldAttribute->createMetadata($reflectionProperty);

            if (! $fieldAttribute instanceof Id) {
                continue;
            }

            $identifier = $fields[$reflectionProperty->name];
        }

        if (! $identifier) {
            throw new RuntimeException(
                sprintf('No identifier defined for mapped class "%s"', $reflectionClass->name),
            );
        }

        return new ObjectMetadata($reflectionClass, $identifier, $fields);
    }

    public function isExcludedProperty(ReflectionProperty $property): bool
    {
        return $property->isStatic();
    }
}
