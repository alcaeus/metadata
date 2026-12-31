<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Exception\Reference;

use Alcaeus\Metadata\CollectionMetadata;
use Alcaeus\Metadata\Exception\MetadataException;
use RuntimeException;

use function sprintf;

class ReferencedDocumentNotFound extends RuntimeException implements MetadataException
{
    /** @param CollectionMetadata<object> $collection */
    public function __construct(CollectionMetadata $collection)
    {
        parent::__construct(sprintf(
            'The referenced document of class "%s" does not exist in collection "%s".',
            $collection->documentMetadata->className,
            $collection->collectionName,
        ));
    }
}
