<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type;

use Alcaeus\Metadata\DocumentMetadata;
use MongoDB\BSON\Document as BSONDocument;
use MongoDB\Codec\DecodeIfSupported;
use MongoDB\Codec\DocumentCodec;
use MongoDB\Codec\EncodeIfSupported;

/**
 * @template DocumentType of object
 * @template-implements DocumentCodec<DocumentType>
 * @template-implements Type<BSONDocument, DocumentType>
 */
final readonly class Document implements Type, DocumentCodec, HasDocumentMetadata
{
    /** @use DecodeIfSupported<BSONDocument, DocumentType> */
    use DecodeIfSupported;
    /** @use EncodeIfSupported<BSONDocument, DocumentType> */
    use EncodeIfSupported;

    /** @param DocumentMetadata<DocumentType> $metadata */
    public function __construct(public private(set) DocumentMetadata $metadata)
    {
    }

    public function canDecode(mixed $value): bool
    {
        return $value instanceof BSONDocument;
    }

    public function canEncode(mixed $value): bool
    {
        return $value instanceof $this->metadata->className;
    }

    /**
     * @param BSONDocument $value
     *
     * @return DocumentType
     */
    public function decode(mixed $value): object
    {
        $metadata = $this->metadata;
        $object = $metadata->class->newLazyGhost(
            static function (object $object) use ($metadata, $value): void {
                self::hydrate($metadata, $object, $value);
            },
        );

        $this->metadata->identifier->setEncodedValue($object, $value->get($this->metadata->identifier->fieldName));

        return $object;
    }

    /** @param DocumentType $value */
    public function encode(mixed $value): BSONDocument
    {
        $fields = [];
        foreach ($this->metadata->fields as $field) {
            $fields[$field->fieldName] = $field->getEncodedValue($value);
        }

        return BSONDocument::fromPHP($fields);
    }

    /**
     * Sets all fields except the identifier, which lazy objects already have
     *
     * @param DocumentMetadata<T> $metadata
     * @param T                   $object
     *
     * @template T of object
     */
    public static function hydrate(DocumentMetadata $metadata, object $object, BSONDocument $data): void
    {
        /**
         * TODO: iterating over the metadata fields leads to loads of random accesses in the BSON document.
         * This could be optimised by iterating over the BSON document instead and looking up the field metadata
         * by field name. For this, DocumentMetadata should keep two arrays of fields, one indexed by field name
         * and one by property name.
         * Note that iterating over the BSON document leads to copying loads of data. This could be avoided by
         * having a more efficient BSON document in future that allows indexing the entire document before
         * working with it, returning just keys, etc.
         */
        foreach ($metadata->fields as $field) {
            if ($field === $metadata->identifier || ! $data->has($field->fieldName)) {
                continue;
            }

            $field->setEncodedValue($object, $data->get($field->fieldName));
        }
    }
}
