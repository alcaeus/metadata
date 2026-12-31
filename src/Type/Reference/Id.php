<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type\Reference;

use MongoDB\Exception\UnsupportedValueException;

/**
 * Stores a reference as the identifier of the referenced document
 *
 * @template DocumentType of object
 * @template-extends Reference<mixed, DocumentType>
 */
final class Id extends Reference
{
    public function canDecode(mixed $value): bool
    {
        return $this->metadata->identifier->type->canDecode($value);
    }

    /** @return DocumentType */
    public function decode(mixed $value): object
    {
        if (! $this->canDecode($value)) {
            throw UnsupportedValueException::invalidDecodableValue($value);
        }

        return $this->getReference($value);
    }

    /** @param DocumentType $value */
    public function encode(mixed $value): mixed
    {
        return $this->getIdentifier($value);
    }
}
