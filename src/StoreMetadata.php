<?php

declare(strict_types=1);

namespace Alcaeus\Metadata;

use Alcaeus\Metadata\Format\Format;

/**
 * A mapped class in a particular place, such as a table, a collection or a web service endpoint
 *
 * @template T of object
 */
final readonly class StoreMetadata implements Metadata
{
    /** @param class-string<T> $className */
    public function __construct(
        public string $name,
        public string $className,
        public Format $format,
    ) {
    }
}
