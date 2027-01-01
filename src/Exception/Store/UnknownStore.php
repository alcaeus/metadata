<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Exception\Store;

use Alcaeus\Metadata\Exception\MetadataException;
use RuntimeException;

use function sprintf;

class UnknownStore extends RuntimeException implements MetadataException
{
    public function __construct(string $name)
    {
        parent::__construct(sprintf('There is no store named "%s".', $name));
    }
}
