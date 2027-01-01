<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\MongoDB;

use Alcaeus\Metadata\Attribute\Reference;
use Alcaeus\Metadata\Type\ReferenceType;
use Attribute;

/** References an object in a store, which MongoDB stores as a DBRef */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class DbReference extends Reference
{
    /** @param class-string $className */
    protected function createReferenceType(string $className): ReferenceType
    {
        return new DbReferenceType($className, $this->store);
    }
}
