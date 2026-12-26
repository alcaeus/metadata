<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type\Reference;

use Alcaeus\Metadata\CollectionMetadata;
use Alcaeus\Metadata\DocumentMetadata;
use Alcaeus\Metadata\Type\Type;
use LogicException;
use MongoDB\Codec\DecodeIfSupported;
use MongoDB\Codec\EncodeIfSupported;
use ReflectionClass;

/**
 * @template BSONType
 * @template DocumentType of object
 * @template-implements Type<BSONType, DocumentType>
 */
abstract class Reference implements Type
{
     /** @use DecodeIfSupported<BSONType, DocumentType> */
    use DecodeIfSupported;
    /** @use EncodeIfSupported<BSONType, DocumentType> */
    use EncodeIfSupported;

    // phpcs:disable
    /** @var DocumentMetadata<DocumentType> */
    protected DocumentMetadata $documentMetadata {
        get => $this->metadata->documentMetadata;
    }
    // phpcs:enable

    /** @param CollectionMetadata<DocumentType> $metadata */
    public function __construct(protected readonly CollectionMetadata $metadata)
    {
    }

    public function canEncode(mixed $value): bool
    {
        return $value instanceof $this->documentMetadata->className;
    }

    /**
     * Creates a lazy-loading proxy object with the given identifier. The identifier is expected in database format
     *
     * @return DocumentType
     */
    protected function createLazyObject(mixed $id): object
    {
        $lazyObject = $this->documentMetadata->class->newLazyGhost(
            static fn (object $object) => throw new LogicException('Initialisation of lazy object is not supported (yet).'),
            ReflectionClass::SKIP_INITIALIZATION_ON_SERIALIZE,
        );

        // Store the identifier in the object
        $this->documentMetadata->identifier->setEncodedValue($lazyObject, $id);

        return $lazyObject;
    }

    /**
     * Returns the identifier value for the given object, encoded for the database
     *
     * @param DocumentType $value
     */
    protected function getIdentifier(object $value): mixed
    {
        return $this->documentMetadata->identifier->getEncodedValue($value);
    }
}
