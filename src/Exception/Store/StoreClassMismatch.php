<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Exception\Store;

use Alcaeus\Metadata\Exception\MetadataException;
use RuntimeException;

use function sprintf;

class StoreClassMismatch extends RuntimeException implements MetadataException
{
    public function __construct(string $name, string $expected, string $actual)
    {
        parent::__construct(sprintf('Store "%s" holds "%s", not "%s".', $name, $actual, $expected));
    }
}
