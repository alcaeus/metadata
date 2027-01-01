<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Loader;

use Alcaeus\Metadata\Attribute\MappedObject;
use Alcaeus\Metadata\Exception\Loader\UnmappedClass;
use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\ObjectMetadata;
use ReflectionAttribute;
use ReflectionClass;

use function assert;

final class AttributeLoader implements Loader
{
    /** @param class-string $className */
    public function isMapped(string $className): bool
    {
        return (bool) new ReflectionClass($className)->getAttributes(MappedObject::class, ReflectionAttribute::IS_INSTANCEOF);
    }

    /**
     * @param class-string<T> $className
     *
     * @return ObjectMetadata<T>
     *
     * @template T of object
     */
    public function load(string $className, MetadataRegistry $registry): ObjectMetadata
    {
        $reflectionClass = new ReflectionClass($className);
        $attributes = $reflectionClass->getAttributes(MappedObject::class, ReflectionAttribute::IS_INSTANCEOF);
        if (! $attributes) {
            throw new UnmappedClass($className);
        }

        $objectAttribute = $attributes[0]->newInstance();
        assert($objectAttribute instanceof MappedObject);

        return $objectAttribute->createMetadata($reflectionClass, $registry);
    }
}
