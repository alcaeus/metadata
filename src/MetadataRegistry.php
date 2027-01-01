<?php

declare(strict_types=1);

namespace Alcaeus\Metadata;

use Alcaeus\Graph\Graph;
use Alcaeus\Metadata\Exception\Loader\UnmappedClass;
use Alcaeus\Metadata\Loader\AttributeLoader;
use Alcaeus\Metadata\Loader\Loader;
use Alcaeus\Metadata\Reference\ReferenceResolver;
use Alcaeus\Metadata\Reference\UnresolvableReferenceResolver;
use ReflectionClass;
use Symfony\Component\TypeInfo\Type;

use function class_exists;

final readonly class MetadataRegistry
{
    /** @var Graph<ObjectMetadata<object>, FieldMetadata> $graph */
    private Graph $graph;

    public function __construct(
        private Loader $loader = new AttributeLoader(),
        public ReferenceResolver $referenceResolver = new UnresolvableReferenceResolver(),
    ) {
        $this->graph = new Graph();
    }

    /**
     * @param class-string<T> $className
     *
     * @return ObjectMetadata<T>
     *
     * @template T of object
     */
    public function getMetadata(string $className): ObjectMetadata
    {
        if ($this->graph->hasNode($className)) {
            return $this->getLoadedMetadata($className);
        }

        return $this->loadMetadata($className);
    }

    /**
     * @param class-string<T> $className
     *
     * @return ObjectMetadata<T>|null
     *
     * @template T of object
     */
    public function tryGetMetadata(string $className): ?ObjectMetadata
    {
        if ($this->graph->hasNode($className)) {
            return $this->getLoadedMetadata($className);
        }

        try {
            return $this->loadMetadata($className);
        } catch (UnmappedClass) {
            return null;
        }
    }

    public function hasMetadata(string $className): bool
    {
        return $this->graph->hasNode($className);
    }

    /**
     * The returned metadata is a lazy object: it is only loaded once something other than the class is accessed. This
     * allows classes to link to themselves or to each other
     *
     * @param class-string<T> $className
     *
     * @return ObjectMetadata<T>
     *
     * @throws UnmappedClass
     *
     * @template T of object
     */
    public function loadMetadata(string $className): ObjectMetadata
    {
        if (! $this->loader->isMapped($className)) {
            throw new UnmappedClass($className);
        }

        $reflector = new ReflectionClass(ObjectMetadata::class);

        /** @var ObjectMetadata<T> $metadata */
        $metadata = $reflector->newLazyProxy(function () use ($className): ObjectMetadata {
            $metadata = $this->loader->load($className, $this);
            $this->connectLinkedClasses($metadata);

            return $metadata;
        });

        // Setting the class up front means that reading the class name does not load the metadata
        $reflector->getProperty('class')->setRawValueWithoutLazyInitialization($metadata, new ReflectionClass($className));

        $this->graph->addNode($className, $metadata);

        return $metadata;
    }

    /** @param ObjectMetadata<object> $metadata */
    private function connectLinkedClasses(ObjectMetadata $metadata): void
    {
        foreach ($metadata->fields as $field) {
            foreach ($this->getLinkedClasses($field->type) as $linkedClass) {
                // Ensures the node exists for loaders that don't get linked metadata from this store
                $this->getMetadata($linkedClass);
                $this->graph->connect($metadata->className, $linkedClass, $field);
            }
        }
    }

    /** @return iterable<class-string> */
    private function getLinkedClasses(Type $type): iterable
    {
        $types = match (true) {
            $type instanceof Type\NullableType => [$type->getWrappedType()],
            $type instanceof Type\UnionType => $type->getTypes(),
            $type instanceof Type\CollectionType => [$type->getCollectionValueType()],
            default => [],
        };

        foreach ($types as $innerType) {
            foreach ($this->getLinkedClasses($innerType) as $linkedClass) {
                yield $linkedClass;
            }
        }

        if (! $type instanceof Type\ObjectType) {
            return;
        }

        /** @var class-string $className */
        $className = $type->getClassName();
        if (! class_exists($className) || ! $this->loader->isMapped($className)) {
            return;
        }

        yield $className;
    }

    /**
     * @param class-string<T> $className
     *
     * @return ObjectMetadata<T>
     *
     * @template T of object
     */
    private function getLoadedMetadata(string $className): ObjectMetadata
    {
        // The graph holds metadata for many classes, but a node is always stored under its own class name
        /** @var ObjectMetadata<T> $metadata */
        $metadata = $this->graph->getNode($className)->data;

        return $metadata;
    }
}
