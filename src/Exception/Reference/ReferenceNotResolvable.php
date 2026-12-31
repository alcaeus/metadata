<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Exception\Reference;

use Alcaeus\Metadata\CollectionMetadata;
use Alcaeus\Metadata\Exception\MetadataException;
use RuntimeException;

use function sprintf;

class ReferenceNotResolvable extends RuntimeException implements MetadataException
{
    /** @param CollectionMetadata<object> $collection */
    public function __construct(CollectionMetadata $collection)
    {
        parent::__construct(sprintf(
            'Cannot load a reference to class "%s" in collection "%s" without a reference resolver.',
            $collection->documentMetadata->className,
            $collection->collectionName,
        ));
    }
}
