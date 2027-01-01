<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Exception\Store;

use Alcaeus\Metadata\Exception\MetadataException;
use RuntimeException;

use function sprintf;

class DuplicateStore extends RuntimeException implements MetadataException
{
    public function __construct(string $name)
    {
        parent::__construct(sprintf('There already is a store named "%s".', $name));
    }
}
