<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Exception\Reference;

use Alcaeus\Metadata\Exception\MetadataException;
use RuntimeException;

use function sprintf;

class NotReferenceable extends RuntimeException implements MetadataException
{
    public function __construct(string $className)
    {
        parent::__construct(sprintf('Class "%s" cannot be referenced, as it has no identifier.', $className));
    }
}
