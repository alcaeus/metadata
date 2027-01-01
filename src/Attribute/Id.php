<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Attribute;

use Attribute;
use Symfony\Component\TypeInfo\Type;

#[Attribute(Attribute::TARGET_PROPERTY)]
final class Id extends Field
{
    /** @param Type<mixed>|string|null $type */
    public function __construct(Type|string|null $type = null, ?string $fieldName = null)
    {
        parent::__construct(
            fieldName: $fieldName,
            type: $type,
        );
    }
}
