<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Reference;

use Alcaeus\Metadata\Exception\Reference\NotReferenceable;
use Alcaeus\Metadata\Exception\Reference\ReferenceNotResolvable;
use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\StoreMetadata;

/** Returns objects that only know their identifier, for use without a means to load them */
final readonly class UnresolvableReferenceResolver implements ReferenceResolver
{
    /**
     * @param StoreMetadata<T> $store
     *
     * @return T
     *
     * @template T of object
     */
    public function getReference(StoreMetadata $store, mixed $identifier, MetadataRegistry $registry): object
    {
        $metadata = $registry->getMetadata($store->className);
        $object = $metadata->class->newLazyGhost(
            static fn () => throw new ReferenceNotResolvable($store),
        );

        $field = $metadata->identifier ?? throw new NotReferenceable($store->className);
        $field->setValue($object, $identifier);

        return $object;
    }
}
