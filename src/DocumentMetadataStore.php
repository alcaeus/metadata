<?php

declare(strict_types=1);

namespace Alcaeus\Metadata;

use Alcaeus\Graph\Graph;
use Alcaeus\Metadata\Exception\Loader\UnmappedClass;
use Alcaeus\Metadata\Loader\AttributeLoader;
use Alcaeus\Metadata\Loader\Loader;
use Alcaeus\Metadata\Reference\ReferenceRegistry;
use Alcaeus\Metadata\Reference\ReferenceResolver;
use Alcaeus\Metadata\Type\HasDocumentMetadata;
use Alcaeus\Metadata\Type\Type;
use Alcaeus\Metadata\Type\WrappingType;
use ReflectionClass;

final readonly class DocumentMetadataStore
{
    /** @var Graph<DocumentMetadata<object>, FieldMetadata<Type<*, *>>> $graph */
    private Graph $graph;

    public ReferenceRegistry $references;

    public function __construct(
        private Loader $loader = new AttributeLoader(),
        ?ReferenceResolver $referenceResolver = null,
    ) {
        $this->graph = new Graph();
        $this->references = new ReferenceRegistry($referenceResolver);
    }

    /**
     * @param class-string<T> $className
     *
     * @return DocumentMetadata<T>
     *
     * @template T of object
     */
    public function getMetadata(string $className): DocumentMetadata
    {
        if ($this->graph->hasNode($className)) {
            return $this->getLoadedMetadata($className);
        }

        return $this->loadMetadata($className);
    }

    /**
     * @param class-string<T> $className
     *
     * @return DocumentMetadata<T>|null
     *
     * @template T of object
     */
    public function tryGetMetadata(string $className): ?DocumentMetadata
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
     * @return DocumentMetadata<T>
     *
     * @throws UnmappedClass
     *
     * @template T of object
     */
    public function loadMetadata(string $className): DocumentMetadata
    {
        if (! $this->loader->isMapped($className)) {
            throw new UnmappedClass($className);
        }

        $reflector = new ReflectionClass(DocumentMetadata::class);

        /** @var DocumentMetadata<T> $metadata */
        $metadata = $reflector->newLazyProxy(function () use ($className): DocumentMetadata {
            $metadata = $this->loader->load($className, $this);
            $this->connectLinkedClasses($metadata);

            return $metadata;
        });

        // Setting the class up front means that reading the class name does not load the metadata
        $reflector->getProperty('class')->setRawValueWithoutLazyInitialization($metadata, new ReflectionClass($className));

        $this->graph->addNode($className, $metadata);

        return $metadata;
    }

    /** @param DocumentMetadata<object> $metadata */
    private function connectLinkedClasses(DocumentMetadata $metadata): void
    {
        foreach ($metadata->fields as $field) {
            foreach ($this->getLinkedClasses($field->type) as $linkedClass) {
                // Ensures the node exists for loaders that don't get linked metadata from this store
                $this->getMetadata($linkedClass);
                $this->graph->connect($metadata->className, $linkedClass, $field);
            }
        }
    }

    /**
     * @param Type<*, *> $type
     *
     * @return iterable<class-string>
     */
    private function getLinkedClasses(Type $type): iterable
    {
        if ($type instanceof HasDocumentMetadata) {
            yield $type->metadata->className;
        }

        if (! $type instanceof WrappingType) {
            return;
        }

        foreach ($type->getWrappedTypes() as $wrappedType) {
            foreach ($this->getLinkedClasses($wrappedType) as $linkedClass) {
                yield $linkedClass;
            }
        }
    }

    /**
     * @param class-string<T> $className
     *
     * @return DocumentMetadata<T>
     *
     * @template T of object
     */
    private function getLoadedMetadata(string $className): DocumentMetadata
    {
        // The graph holds metadata for many classes, but a node is always stored under its own class name
        /** @var DocumentMetadata<T> $metadata */
        $metadata = $this->graph->getNode($className)->data;

        return $metadata;
    }
}
