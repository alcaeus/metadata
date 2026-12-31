<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type;

use MongoDB\Codec\DecodeIfSupported;
use MongoDB\Codec\EncodeIfSupported;

use function is_int;

/** @template-implements Type<scalar|null, int> */
final readonly class IntType implements Type
{
    /** @use DecodeIfSupported<scalar|null, int> */
    use DecodeIfSupported;
    /** @use EncodeIfSupported<scalar|null, int> */
    use EncodeIfSupported;

    public function canDecode(mixed $value): bool
    {
        return is_int($value);
    }

    public function canEncode(mixed $value): bool
    {
        return is_int($value);
    }

    public function decode(mixed $value): int
    {
        return (int) $value;
    }

    public function encode(mixed $value): int
    {
        return (int) $value;
    }
}
