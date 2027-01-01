<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Codec;

use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;
use Alcaeus\Metadata\Exception\Reference\MissingIdentifier;
use Alcaeus\Metadata\Format\Format;
use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\StoreMetadata;

/**
 * Stores a reference as the identifier of the referenced object, in the format of the referencing object
 *
 * @template ObjectType of object
 */
final readonly class ReferenceCodec implements Codec
{
    /** @param StoreMetadata<ObjectType> $store */
    public function __construct(
        private StoreMetadata $store,
        private Format $format,
        private MetadataRegistry $registry,
    ) {
    }

    public function canDecode(mixed $value): bool
    {
        return $this->identifierCodec()->canDecode($value);
    }

    /** @return ObjectType */
    public function decode(mixed $value): object
    {
        if (! $this->canDecode($value)) {
            throw UnsupportedValue::invalidDecodableValue($value);
        }

        // The resolver may read from another kind of storage, so it gets the PHP value
        return $this->registry->referenceResolver->getReference(
            $this->store,
            $this->identifierCodec()->decode($value),
            $this->registry,
        );
    }

    public function canEncode(mixed $value): bool
    {
        return $value instanceof $this->store->objectMetadata->className;
    }

    /**
     * Returns the identifier of the object as stored, without loading the object
     *
     * @param ObjectType $value
     */
    public function encode(mixed $value): mixed
    {
        if (! $this->canEncode($value)) {
            throw UnsupportedValue::invalidEncodableValue($value);
        }

        $identifier = $this->store->objectMetadata->identifier;
        if (! $identifier->property->isInitialized($value) || $identifier->getValue($value) === null) {
            throw new MissingIdentifier($this->store->objectMetadata->className);
        }

        return $this->identifierCodec()->encode($identifier->getValue($value));
    }

    /**
     * Not kept, as building it loads the metadata of the referenced class
     */
    private function identifierCodec(): Codec
    {
        return $this->format->codecFor($this->store->objectMetadata->identifier->type, $this->registry);
    }
}
