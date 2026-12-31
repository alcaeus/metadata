<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Attribute;

use Alcaeus\Metadata\CollectionMetadata;
use Alcaeus\Metadata\Reference\ReferenceResolver;
use Alcaeus\Metadata\Type\Reference\Id as IdType;
use Attribute;

/** References documents in a collection, storing the identifier of the referenced document */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class IdReference extends Reference
{
    /**
     * @param CollectionMetadata<object> $collection
     *
     * @return IdType<object>
     */
    protected function createReferenceType(CollectionMetadata $collection, ReferenceResolver $resolver): IdType
    {
        return new IdType($collection, $resolver);
    }
}
