<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Codec;

use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;

use function is_int;
use function is_numeric;
use function is_string;
use function preg_match;

final readonly class IntCodec implements LooseCodec
{
    public function canDecodeExactly(mixed $value): bool
    {
        return is_int($value);
    }

    /** @phpstan-assert-if-true int|string $value */
    public function canDecode(mixed $value): bool
    {
        if (is_int($value)) {
            return true;
        }

        // Adding zero turns a numeric string into an integer, or into a float if it doesn't fit
        return is_string($value)
            && is_numeric($value)
            && preg_match('/^-?[0-9]+$/D', $value) === 1
            && is_int($value + 0);
    }

    /** @phpstan-assert-if-true int $value */
    public function canEncode(mixed $value): bool
    {
        return is_int($value);
    }

    public function decode(mixed $value): int
    {
        if (! $this->canDecode($value)) {
            throw UnsupportedValue::invalidDecodableValue($value);
        }

        return (int) $value;
    }

    public function encode(mixed $value): int
    {
        if (! $this->canEncode($value)) {
            throw UnsupportedValue::invalidEncodableValue($value);
        }

        return (int) $value;
    }
}
