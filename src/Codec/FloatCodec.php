<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Codec;

use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;

use function is_finite;
use function is_float;
use function is_int;
use function is_numeric;
use function is_string;
use function trim;

final readonly class FloatCodec implements LooseCodec
{
    public function canDecodeExactly(mixed $value): bool
    {
        return is_float($value) || is_int($value);
    }

    /** @phpstan-assert-if-true float|int|string $value */
    public function canDecode(mixed $value): bool
    {
        if ($this->canDecodeExactly($value)) {
            return true;
        }

        // is_numeric() allows surrounding whitespace, and numbers too large for a float become infinite
        return is_string($value)
            && is_numeric($value)
            && trim($value) === $value
            && is_finite((float) $value);
    }

    /** @phpstan-assert-if-true float|int $value */
    public function canEncode(mixed $value): bool
    {
        return is_float($value) || is_int($value);
    }

    public function decode(mixed $value): float
    {
        if (! $this->canDecode($value)) {
            throw UnsupportedValue::invalidDecodableValue($value);
        }

        return (float) $value;
    }

    public function encode(mixed $value): float
    {
        if (! $this->canEncode($value)) {
            throw UnsupportedValue::invalidEncodableValue($value);
        }

        return (float) $value;
    }
}
