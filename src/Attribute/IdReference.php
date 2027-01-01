<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Attribute;

use Alcaeus\Metadata\Reference\ReferenceResolver;
use Alcaeus\Metadata\StoreMetadata;
use Alcaeus\Metadata\Type\Reference\Id as IdType;
use Attribute;

/** References objects in a store, storing the identifier of the referenced object */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class IdReference extends Reference
{
    /**
     * @param StoreMetadata<object> $store
     *
     * @return IdType<object>
     */
    protected function createReferenceType(StoreMetadata $store, ReferenceResolver $resolver): IdType
    {
        return new IdType($store, $resolver);
    }
}
