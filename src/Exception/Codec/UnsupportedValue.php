<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Exception\Codec;

use Alcaeus\Metadata\Exception\MetadataException;
use InvalidArgumentException;

use function get_debug_type;
use function sprintf;

class UnsupportedValue extends InvalidArgumentException implements MetadataException
{
    public static function invalidDecodableValue(mixed $value): self
    {
        return new self(sprintf('Cannot decode value of type "%s".', get_debug_type($value)));
    }

    public static function invalidEncodableValue(mixed $value): self
    {
        return new self(sprintf('Cannot encode value of type "%s".', get_debug_type($value)));
    }
}
