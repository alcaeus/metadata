<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type;

use MongoDB\Codec\DecodeIfSupported;
use MongoDB\Codec\EncodeIfSupported;
use MongoDB\Exception\UnsupportedValueException;
use Stringable;

use function is_float;
use function is_int;
use function is_string;

/** @template-implements LooseType<scalar|Stringable|null, string> */
final readonly class StringType implements LooseType
{
    /** @use DecodeIfSupported<scalar|Stringable|null, string> */
    use DecodeIfSupported;
    /** @use EncodeIfSupported<scalar|Stringable|null, string> */
    use EncodeIfSupported;

    public function canDecodeExactly(mixed $value): bool
    {
        return is_string($value);
    }

    public function canDecode(mixed $value): bool
    {
        return is_string($value) || is_int($value) || is_float($value) || $value instanceof Stringable;
    }

    public function canEncode(mixed $value): bool
    {
        return is_string($value);
    }

    public function decode(mixed $value): string
    {
        if (! $this->canDecode($value)) {
            throw UnsupportedValueException::invalidDecodableValue($value);
        }

        return (string) $value;
    }

    public function encode(mixed $value): string
    {
        if (! $this->canEncode($value)) {
            throw UnsupportedValueException::invalidEncodableValue($value);
        }

        return (string) $value;
    }
}
