<?php

declare(strict_types=1);

namespace Alcaeus\Metadata;

/** @template T of object */
final readonly class StoreMetadata implements Metadata
{
    /** @param ObjectMetadata<T> $objectMetadata */
    public function __construct(
        public string $storeName,
        public ObjectMetadata $objectMetadata,
    ) {
    }
}
