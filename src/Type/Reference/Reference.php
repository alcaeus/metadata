<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type\Reference;

use Alcaeus\Metadata\Exception\Reference\MissingIdentifier;
use Alcaeus\Metadata\ObjectMetadata;
use Alcaeus\Metadata\Reference\ReferenceResolver;
use Alcaeus\Metadata\StoreMetadata;
use Alcaeus\Metadata\Type\HasObjectMetadata;
use Alcaeus\Metadata\Type\Type;
use MongoDB\Codec\DecodeIfSupported;
use MongoDB\Codec\EncodeIfSupported;
use MongoDB\Exception\UnsupportedValueException;

/**
 * @template BSONType
 * @template DocumentType of object
 * @template-implements Type<BSONType, DocumentType>
 */
abstract class Reference implements Type, HasObjectMetadata
{
    /** @use DecodeIfSupported<BSONType, DocumentType> */
    use DecodeIfSupported;
    /** @use EncodeIfSupported<BSONType, DocumentType> */
    use EncodeIfSupported;

    /** @var ObjectMetadata<object> */
    public private(set) ObjectMetadata $metadata;

    /** @param StoreMetadata<DocumentType> $store */
    public function __construct(
        public readonly StoreMetadata $store,
        private readonly ReferenceResolver $resolver,
    ) {
        $this->metadata = $store->objectMetadata;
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
        return $this->resolver->getReference($this->store, $this->metadata->identifier->type->decode($identifier));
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
