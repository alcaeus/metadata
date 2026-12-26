<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type\Reference;

use MongoDB\BSON\Document;

/**
 * @template DocumentType of object
 * @template-extends Reference<Document, DocumentType>
 */
final class DbRef extends Reference
{
    public function canDecode(mixed $value): bool
    {
        return $value instanceof Document;
    }

    public function decode(mixed $value): object
    {
        return $this->createLazyObject($value->get('$id'));
    }

    public function encode(mixed $value): Document
    {
        return Document::fromPHP([
            '$ref' => $this->metadata->collectionName,
            '$id' => $this->getIdentifier($value),
        ]);
    }
}
