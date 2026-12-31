<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type;

/** Marks types that delegate to other types, so that links to classes nested inside them can be found */
interface WrappingType
{
    /** @return list<Type<*, *>> */
    public function getWrappedTypes(): array;
}
