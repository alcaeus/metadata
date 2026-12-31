<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type;

use MongoDB\Codec\DecodeIfSupported;
use MongoDB\Codec\EncodeIfSupported;

use function is_int;

/** @template-implements Type<mixed, int> */
final readonly class IntType implements Type
{
    /** @use DecodeIfSupported<mixed, int> */
    use DecodeIfSupported;
    /** @use EncodeIfSupported<mixed, int> */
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
