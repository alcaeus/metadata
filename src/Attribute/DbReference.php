<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Attribute;

use Alcaeus\Metadata\MongoDB\DbReferenceType;
use Alcaeus\Metadata\Type\ReferenceType;
use Attribute;

/** References objects in a store, storing a DBRef */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class DbReference extends Reference
{
    /** @param class-string $className */
    protected function createReferenceType(string $className): ReferenceType
    {
        return new DbReferenceType($className, $this->store);
    }
}
