<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Attribute;

use Alcaeus\Metadata\Reference\ReferenceResolver;
use Alcaeus\Metadata\StoreMetadata;
use Alcaeus\Metadata\Type\Reference\DbRef as DbRefType;
use Attribute;

/** References objects in a store, storing a DBRef */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class DbReference extends Reference
{
    /**
     * @param StoreMetadata<object> $store
     *
     * @return DbRefType<object>
     */
    protected function createReferenceType(StoreMetadata $store, ReferenceResolver $resolver): DbRefType
    {
        return new DbRefType($store, $resolver);
    }
}
