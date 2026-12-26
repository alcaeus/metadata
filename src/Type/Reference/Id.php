<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type\Reference;

/**
 * @template DocumentType of object
 * @template-extends Reference<mixed, DocumentType>
 */
final class Id extends Reference
{
    public function canDecode(mixed $value): bool
    {
        return true;
    }

    public function decode(mixed $value): object
    {
        return $this->createLazyObject($value);
    }

    public function encode(mixed $value): mixed
    {
        return $this->getIdentifier($value);
    }
}
