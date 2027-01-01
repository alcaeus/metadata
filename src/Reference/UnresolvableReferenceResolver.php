<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Reference;

use Alcaeus\Metadata\Exception\Reference\ReferenceNotResolvable;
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
    public function getReference(StoreMetadata $store, mixed $identifier): object
    {
        $metadata = $store->objectMetadata;
        $object = $metadata->class->newLazyGhost(
            static fn () => throw new ReferenceNotResolvable($store),
        );
        $metadata->identifier->setDecodedValue($object, $identifier);

        return $object;
    }
}
