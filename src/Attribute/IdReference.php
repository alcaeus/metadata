<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Attribute;

use Alcaeus\Metadata\Type\ReferenceType;
use Attribute;

/** References objects in a store, storing the identifier of the referenced object */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class IdReference extends Reference
{
    /** @param class-string $className */
    protected function createReferenceType(string $className): ReferenceType
    {
        return new ReferenceType($className, $this->store);
    }
}
