<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type\Reference;

use MongoDB\BSON\Document;
use MongoDB\Exception\UnsupportedValueException;

/**
 * Stores a reference as a DBRef. Referencing another database is not supported
 *
 * @template DocumentType of object
 * @template-extends Reference<Document, DocumentType>
 */
final class DbRef extends Reference
{
    public function canDecode(mixed $value): bool
    {
        return $value instanceof Document
            && $value->has('$ref')
            && $value->get('$ref') === $this->collection->collectionName
            && $value->has('$id')
            && ! $value->has('$db')
            && $this->metadata->identifier->type->canDecode($value->get('$id'));
    }

    /**
     * @param Document $value
     *
     * @return DocumentType
     */
    public function decode(mixed $value): object
    {
        if (! $this->canDecode($value)) {
            throw UnsupportedValueException::invalidDecodableValue($value);
        }

        return $this->getReference($value->get('$id'));
    }

    /** @param DocumentType $value */
    public function encode(mixed $value): Document
    {
        return Document::fromPHP([
            '$ref' => $this->collection->collectionName,
            '$id' => $this->getIdentifier($value),
        ]);
    }
}
