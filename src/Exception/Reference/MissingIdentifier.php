<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Exception\Reference;

use Alcaeus\Metadata\Exception\MetadataException;
use RuntimeException;

use function sprintf;

class MissingIdentifier extends RuntimeException implements MetadataException
{
    public function __construct(string $className)
    {
        parent::__construct(sprintf('Cannot reference an object of class "%s" that has no identifier.', $className));
    }
}
