<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type;

use MongoDB\Codec\DecodeIfSupported;
use MongoDB\Codec\EncodeIfSupported;
use MongoDB\Exception\UnsupportedValueException;

use function is_finite;
use function is_float;
use function is_int;
use function is_numeric;
use function is_string;
use function trim;

/** @template-implements LooseType<scalar|null, float> */
final readonly class FloatType implements LooseType
{
    /** @use DecodeIfSupported<scalar|null, float> */
    use DecodeIfSupported;
    /** @use EncodeIfSupported<scalar|null, float> */
    use EncodeIfSupported;

    public function canDecodeExactly(mixed $value): bool
    {
        return is_float($value) || is_int($value);
    }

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

    public function canEncode(mixed $value): bool
    {
        return is_float($value) || is_int($value);
    }

    public function decode(mixed $value): float
    {
        if (! $this->canDecode($value)) {
            throw UnsupportedValueException::invalidDecodableValue($value);
        }

        return (float) $value;
    }

    public function encode(mixed $value): float
    {
        if (! $this->canEncode($value)) {
            throw UnsupportedValueException::invalidEncodableValue($value);
        }

        return (float) $value;
    }
}
