<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Reference;

use Alcaeus\Metadata\CollectionMetadata;
use Alcaeus\Metadata\Exception\Reference\ReferenceNotResolvable;

/** Returns objects that only know their identifier, for use without a means to load them */
final readonly class UnresolvableReferenceResolver implements ReferenceResolver
{
    /**
     * @param CollectionMetadata<T> $collection
     *
     * @return T
     *
     * @template T of object
     */
    public function getReference(CollectionMetadata $collection, mixed $identifier): object
    {
        $metadata = $collection->documentMetadata;
        $object = $metadata->class->newLazyGhost(
            static fn () => throw new ReferenceNotResolvable($collection),
        );
        $metadata->identifier->setDecodedValue($object, $identifier);

        return $object;
    }
}
