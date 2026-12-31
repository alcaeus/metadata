<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type;

use MongoDB\Codec\DecodeIfSupported;
use MongoDB\Codec\EncodeIfSupported;
use Stringable;

use function is_string;

/** @template-implements Type<scalar|Stringable|null, string> */
final readonly class StringType implements Type
{
    /** @use DecodeIfSupported<scalar|Stringable|null, string> */
    use DecodeIfSupported;
    /** @use EncodeIfSupported<scalar|Stringable|null, string> */
    use EncodeIfSupported;

    public function canDecode(mixed $value): bool
    {
        return is_string($value);
    }

    public function canEncode(mixed $value): bool
    {
        return is_string($value);
    }

    public function decode(mixed $value): string
    {
        return (string) $value;
    }

    public function encode(mixed $value): string
    {
        return (string) $value;
    }
}
