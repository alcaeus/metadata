<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type;

use MongoDB\Codec\DecodeIfSupported;
use MongoDB\Codec\EncodeIfSupported;
use MongoDB\Exception\UnsupportedValueException;

use function is_int;
use function is_numeric;
use function is_string;
use function preg_match;

/** @template-implements LooseType<scalar|null, int> */
final readonly class IntType implements LooseType
{
    /** @use DecodeIfSupported<scalar|null, int> */
    use DecodeIfSupported;
    /** @use EncodeIfSupported<scalar|null, int> */
    use EncodeIfSupported;

    public function canDecodeExactly(mixed $value): bool
    {
        return is_int($value);
    }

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

    public function canEncode(mixed $value): bool
    {
        return is_int($value);
    }

    public function decode(mixed $value): int
    {
        if (! $this->canDecode($value)) {
            throw UnsupportedValueException::invalidDecodableValue($value);
        }

        return (int) $value;
    }

    public function encode(mixed $value): int
    {
        if (! $this->canEncode($value)) {
            throw UnsupportedValueException::invalidEncodableValue($value);
        }

        return (int) $value;
    }
}
