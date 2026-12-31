<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Loader;

use Alcaeus\Metadata\DocumentMetadata;
use Alcaeus\Metadata\DocumentMetadataStore;

interface Loader
{
    /**
     * Whether this loader can provide metadata for the class. This has to be cheap, as it is used to decide whether a
     * class is mapped without loading its metadata
     *
     * @param class-string $className
     */
    public function isMapped(string $className): bool;

    /**
     * @param class-string<T> $className
     *
     * @return DocumentMetadata<T>
     *
     * @template T of object
     */
    public function load(string $className, DocumentMetadataStore $store): DocumentMetadata;
}
