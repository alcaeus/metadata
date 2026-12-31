<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type;

use MongoDB\Codec\DecodeIfSupported;
use MongoDB\Codec\EncodeIfSupported;

use function is_float;
use function is_int;

/** @template-implements Type<scalar|null, float> */
final readonly class FloatType implements Type
{
    /** @use DecodeIfSupported<scalar|null, float> */
    use DecodeIfSupported;
    /** @use EncodeIfSupported<scalar|null, float> */
    use EncodeIfSupported;

    public function canDecode(mixed $value): bool
    {
        return is_float($value) || is_int($value);
    }

    public function canEncode(mixed $value): bool
    {
        return is_float($value) || is_int($value);
    }

    public function decode(mixed $value): float
    {
        return (float) $value;
    }

    public function encode(mixed $value): float
    {
        return (float) $value;
    }
}
