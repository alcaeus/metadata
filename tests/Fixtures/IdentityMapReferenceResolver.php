<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Fixtures;

use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\MongoDB\MongoDBFormat;
use Alcaeus\Metadata\MongoDB\ObjectCodec;
use Alcaeus\Metadata\Reference\ReferenceResolver;
use Alcaeus\Metadata\StoreMetadata;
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

    public function register(string $storeName, int $identifier, object $object): void
    {
        $this->objects[$storeName . '/' . $identifier] = $object;
    }

    /**
     * @param StoreMetadata<T> $store
     *
     * @return T
     *
     * @template T of object
     */
    public function getReference(StoreMetadata $store, mixed $identifier, MetadataRegistry $registry): object
    {
        assert(is_int($identifier));
        $metadata = $store->objectMetadata;
        $key = $store->storeName . '/' . $identifier;

        if (isset($this->objects[$key])) {
            assert($this->objects[$key] instanceof $metadata->className);

            return $this->objects[$key];
        }

        $object = $metadata->class->newLazyGhost(
            function (object $object) use ($metadata, $identifier, $registry): void {
                (new ObjectCodec($metadata, new MongoDBFormat(), $registry))
                    ->hydrate($object, BSONDocument::fromPHP($this->documents[$identifier]));
            },
        );
        $metadata->identifier->setValue($object, $identifier);
        $this->register($store->storeName, $identifier, $object);

        return $object;
    }
}
