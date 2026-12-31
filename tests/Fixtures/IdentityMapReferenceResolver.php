<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Fixtures;

use Alcaeus\Metadata\CollectionMetadata;
use Alcaeus\Metadata\Reference\ReferenceResolver;
use Alcaeus\Metadata\Type\Document;
use MongoDB\BSON\Document as BSONDocument;

use function assert;
use function is_int;

/** A minimal version of what a storage layer has to provide: lazy loading and an identity map */
class IdentityMapReferenceResolver implements ReferenceResolver
{
    /** @var array<string, object> */
    private array $objects = [];

    /** @param array<int, array<string, mixed>> $documents */
    public function __construct(private readonly array $documents = [])
    {
    }

    public function register(string $collectionName, int $identifier, object $object): void
    {
        $this->objects[$collectionName . '/' . $identifier] = $object;
    }

    /**
     * @param CollectionMetadata<T> $collection
     *
     * @return T
     *
     * @template T of object
     */
    public function getReference(CollectionMetadata $collection, mixed $identifier): object
    {
        assert(is_int($identifier));
        $metadata = $collection->documentMetadata;
        $key = $collection->collectionName . '/' . $identifier;

        if (isset($this->objects[$key])) {
            assert($this->objects[$key] instanceof $metadata->className);

            return $this->objects[$key];
        }

        $object = $metadata->class->newLazyGhost(
            function (object $object) use ($metadata, $identifier): void {
                Document::hydrate($metadata, $object, BSONDocument::fromPHP($this->documents[$identifier]));
            },
        );
        $metadata->identifier->setEncodedValue($object, $identifier);
        $this->register($collection->collectionName, $identifier, $object);

        return $object;
    }
}
