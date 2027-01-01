<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Exception\Reference;

use Alcaeus\Metadata\Exception\MetadataException;
use Alcaeus\Metadata\StoreMetadata;
use RuntimeException;

use function sprintf;

class ReferenceNotResolvable extends RuntimeException implements MetadataException
{
    /** @param StoreMetadata<object> $store */
    public function __construct(StoreMetadata $store)
    {
        parent::__construct(sprintf(
            'Cannot load a reference to class "%s" in store "%s" without a reference resolver.',
            $store->objectMetadata->className,
            $store->storeName,
        ));
    }
}
