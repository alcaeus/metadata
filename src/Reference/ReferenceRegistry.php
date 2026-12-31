<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Reference;

use Alcaeus\Metadata\CollectionMetadata;
use Alcaeus\Metadata\Exception\Reference\ReferencedDocumentNotFound;
use Alcaeus\Metadata\Exception\Reference\ReferenceNotResolvable;
use Alcaeus\Metadata\Type\Document;
use MongoDB\BSON\Document as BSONDocument;
use WeakReference;

use function assert;

/**
 * Creates the objects for references. A collection and identifier yield the same object for as long as something holds
 * on to it, which keeps cyclic references finite
 */
final class ReferenceRegistry
{
    /** @var array<string, WeakReference<object>> */
    private array $objects = [];

    public function __construct(private readonly ?ReferenceResolver $resolver = null)
    {
    }

    /**
     * Returns an object that is only resolved once something other than its identifier is accessed
     *
     * @param CollectionMetadata<T> $collection
     * @param mixed                 $identifier The identifier as stored in the database
     *
     * @return T
     *
     * @template T of object
     */
    public function getReference(CollectionMetadata $collection, mixed $identifier): object
    {
        $metadata = $collection->documentMetadata;
        $key = $metadata->className . "\0" . $collection->collectionName . "\0" . BSONDocument::fromPHP(['id' => $identifier]);

        $object = ($this->objects[$key] ?? null)?->get();
        if ($object !== null) {
            // The class name is part of the key, so this is always true
            assert($object instanceof $metadata->className);

            return $object;
        }

        $object = $metadata->class->newLazyGhost(
            function (object $object) use ($collection, $identifier): void {
                if ($this->resolver === null) {
                    throw new ReferenceNotResolvable($collection);
                }

                $document = $this->resolver->resolve($collection, $identifier)
                    ?? throw new ReferencedDocumentNotFound($collection);

                Document::hydrate($collection->documentMetadata, $object, $document);
            },
        );

        $metadata->identifier->setEncodedValue($object, $identifier);
        $this->objects[$key] = WeakReference::create($object);

        return $object;
    }
}
