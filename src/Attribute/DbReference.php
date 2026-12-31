<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Attribute;

use Alcaeus\Metadata\CollectionMetadata;
use Alcaeus\Metadata\Reference\ReferenceRegistry;
use Alcaeus\Metadata\Type\Reference\DbRef as DbRefType;
use Attribute;

/** References documents in a collection, storing a DBRef */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class DbReference extends Reference
{
    /**
     * @param CollectionMetadata<object> $collection
     *
     * @return DbRefType<object>
     */
    protected function createReferenceType(CollectionMetadata $collection, ReferenceRegistry $references): DbRefType
    {
        return new DbRefType($collection, $references);
    }
}
