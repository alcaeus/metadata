<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Reference;

use Alcaeus\Metadata\CollectionMetadata;
use MongoDB\BSON\Document;

/** Fetches the data of a referenced document when it is first needed */
interface ReferenceResolver
{
    /**
     * @param CollectionMetadata<object> $collection
     * @param mixed                      $identifier The identifier as stored in the database
     *
     * @return Document|null null if the document does not exist
     */
    public function resolve(CollectionMetadata $collection, mixed $identifier): ?Document;
}
