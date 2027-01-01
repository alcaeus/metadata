<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type\Reference;

use Alcaeus\Metadata\CollectionMetadata;
use Alcaeus\Metadata\DocumentMetadata;
use Alcaeus\Metadata\Exception\Reference\MissingIdentifier;
use Alcaeus\Metadata\Reference\ReferenceResolver;
use Alcaeus\Metadata\Type\HasDocumentMetadata;
use Alcaeus\Metadata\Type\Type;
use MongoDB\Codec\DecodeIfSupported;
use MongoDB\Codec\EncodeIfSupported;
use MongoDB\Exception\UnsupportedValueException;

/**
 * @template BSONType
 * @template DocumentType of object
 * @template-implements Type<BSONType, DocumentType>
 */
abstract class Reference implements Type, HasDocumentMetadata
{
    /** @use DecodeIfSupported<BSONType, DocumentType> */
    use DecodeIfSupported;
    /** @use EncodeIfSupported<BSONType, DocumentType> */
    use EncodeIfSupported;

    /** @var DocumentMetadata<object> */
    public private(set) DocumentMetadata $metadata;

    /** @param CollectionMetadata<DocumentType> $collection */
    public function __construct(
        public readonly CollectionMetadata $collection,
        private readonly ReferenceResolver $resolver,
    ) {
        $this->metadata = $collection->documentMetadata;
    }

    public function canEncode(mixed $value): bool
    {
        return $value instanceof $this->metadata->className;
    }

    /**
     * @param mixed $identifier The identifier as stored in the database
     *
     * @return DocumentType
     */
    protected function getReference(mixed $identifier): object
    {
        // The resolver may read from another kind of storage, so it gets the PHP value
        return $this->resolver->getReference($this->collection, $this->metadata->identifier->type->decode($identifier));
    }

    /** Returns the identifier of the object as stored in the database, without loading the object */
    protected function getIdentifier(mixed $value): mixed
    {
        if (! $this->canEncode($value)) {
            throw UnsupportedValueException::invalidEncodableValue($value);
        }

        $identifier = $this->metadata->identifier;
        if (! $identifier->property->isInitialized($value) || $identifier->getDecodedValue($value) === null) {
            throw new MissingIdentifier($this->metadata->className);
        }

        return $identifier->getEncodedValue($value);
    }
}
