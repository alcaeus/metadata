<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Reference;

use Alcaeus\Metadata\CollectionMetadata;

/**
 * Provides the objects for references. Loading them and keeping track of their identity is up to the implementation
 */
interface ReferenceResolver
{
    /**
     * Returns the object for a reference. This is called while the referencing document is hydrated, so implementations
     * would usually return a lazy object that is only loaded once something other than its identifier is accessed.
     * Lazy objects must not use ReflectionClass::SKIP_INITIALIZATION_ON_SERIALIZE, or they are serialised without data
     *
     * @param CollectionMetadata<T> $collection
     * @param mixed                 $identifier The identifier as the PHP value of the identifier property
     *
     * @return T
     *
     * @template T of object
     */
    public function getReference(CollectionMetadata $collection, mixed $identifier): object;
}
