<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\MongoDB;

use Alcaeus\Metadata\Codec\Codec;
use Alcaeus\Metadata\FieldMetadata;
use Alcaeus\Metadata\Format\Format;
use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\ObjectMetadata;
use MongoDB\BSON\Document as BSONDocument;
use MongoDB\Codec\DecodeIfSupported;
use MongoDB\Codec\DocumentCodec;
use MongoDB\Codec\EncodeIfSupported;

/**
 * @template DocumentType of object
 * @template-implements DocumentCodec<DocumentType>
 */
final class ObjectCodec implements Codec, DocumentCodec
{
    /** @use DecodeIfSupported<BSONDocument, DocumentType> */
    use DecodeIfSupported;
    /** @use EncodeIfSupported<BSONDocument, DocumentType> */
    use EncodeIfSupported;

    /** @var array<string, Codec> */
    private array $fieldCodecs = [];

    /** @param ObjectMetadata<DocumentType> $metadata */
    public function __construct(
        private readonly ObjectMetadata $metadata,
        private readonly Format $format,
        private readonly MetadataRegistry $registry,
    ) {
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
        $object = $this->metadata->class->newLazyGhost(
            function (object $object) use ($value): void {
                $this->hydrate($object, $value);
            },
        );

        $this->decodeField($this->metadata->identifier, $object, $value->get($this->metadata->identifier->fieldName));

        return $object;
    }

    /** @param DocumentType $value */
    public function encode(mixed $value): BSONDocument
    {
        $fields = [];
        foreach ($this->metadata->fields as $field) {
            $fields[$field->fieldName] = $this->fieldCodec($field)->encode($field->getValue($value));
        }

        return BSONDocument::fromPHP($fields);
    }

    /**
     * Sets all fields except the identifier, which lazy objects already have
     *
     * @param DocumentType $object
     */
    public function hydrate(object $object, BSONDocument $data): void
    {
        /**
         * TODO: iterating over the metadata fields leads to loads of random accesses in the BSON document.
         * This could be optimised by iterating over the BSON document instead and looking up the field metadata
         * by field name. For this, ObjectMetadata should keep two arrays of fields, one indexed by field name
         * and one by property name.
         * Note that iterating over the BSON document leads to copying loads of data. This could be avoided by
         * having a more efficient BSON document in future that allows indexing the entire document before
         * working with it, returning just keys, etc.
         */
        foreach ($this->metadata->fields as $field) {
            if ($field === $this->metadata->identifier || ! $data->has($field->fieldName)) {
                continue;
            }

            $this->decodeField($field, $object, $data->get($field->fieldName));
        }
    }

    private function decodeField(FieldMetadata $field, object $object, mixed $value): void
    {
        $field->setValue($object, $this->fieldCodec($field)->decode($value));
    }

    /**
     * Built on first use, so that classes can embed themselves or each other
     */
    private function fieldCodec(FieldMetadata $field): Codec
    {
        return $this->fieldCodecs[$field->propertyName] ??= $this->format->codecFor($field->type, $this->registry);
    }
}
