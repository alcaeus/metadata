<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Reference;

use Alcaeus\Metadata\CollectionMetadata;
use MongoDB\BSON\Document;
use MongoDB\Database;

use function assert;

final readonly class DatabaseReferenceResolver implements ReferenceResolver
{
    public function __construct(private Database $database)
    {
    }

    /** @param CollectionMetadata<object> $collection */
    public function resolve(CollectionMetadata $collection, mixed $identifier): ?Document
    {
        $document = $this->database
            ->selectCollection($collection->collectionName)
            ->findOne(['_id' => $identifier], ['typeMap' => ['root' => 'bson']]);
        assert($document === null || $document instanceof Document);

        return $document;
    }
}
