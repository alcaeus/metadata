<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\MongoDB;

use Alcaeus\Metadata\Codec\MappedObjectCodec;
use Alcaeus\Metadata\FieldMetadata;
use MongoDB\BSON\Document as BSONDocument;
use MongoDB\Codec\DecodeIfSupported;
use MongoDB\Codec\DocumentCodec;
use MongoDB\Codec\EncodeIfSupported;

use function assert;

/**
 * Stores a mapped object as a BSON document, with the identifier as "_id"
 *
 * @template T of object
 * @template-extends MappedObjectCodec<T>
 * @template-implements DocumentCodec<T>
 */
final class ObjectCodec extends MappedObjectCodec implements DocumentCodec
{
    /** @use DecodeIfSupported<BSONDocument, T> */
    use DecodeIfSupported;
    /** @use EncodeIfSupported<BSONDocument, T> */
    use EncodeIfSupported;

    public function canDecode(mixed $value): bool
    {
        return $value instanceof BSONDocument;
    }

    public function encode(mixed $value): BSONDocument
    {
        $document = parent::encode($value);
        assert($document instanceof BSONDocument);

        return $document;
    }

    protected function fieldName(FieldMetadata $field, bool $isIdentifier): string
    {
        return $isIdentifier ? '_id' : $field->fieldName;
    }

    protected function hasField(mixed $record, string $name): bool
    {
        assert($record instanceof BSONDocument);

        return $record->has($name);
    }

    protected function getField(mixed $record, string $name): mixed
    {
        assert($record instanceof BSONDocument);

        return $record->get($name);
    }

    /** @param array<string, mixed> $fields */
    protected function createRecord(array $fields): BSONDocument
    {
        return BSONDocument::fromPHP($fields);
    }
}
