<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Codec;

use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;
use Stringable;

use function is_float;
use function is_int;
use function is_string;

final readonly class StringCodec implements LooseCodec
{
    public function canDecodeExactly(mixed $value): bool
    {
        return is_string($value);
    }

    /** @phpstan-assert-if-true string|int|float|Stringable $value */
    public function canDecode(mixed $value): bool
    {
        return is_string($value) || is_int($value) || is_float($value) || $value instanceof Stringable;
    }

    /** @phpstan-assert-if-true string $value */
    public function canEncode(mixed $value): bool
    {
        return is_string($value);
    }

    public function decode(mixed $value): string
    {
        if (! $this->canDecode($value)) {
            throw UnsupportedValue::invalidDecodableValue($value);
        }

        return (string) $value;
    }

    public function encode(mixed $value): string
    {
        if (! $this->canEncode($value)) {
            throw UnsupportedValue::invalidEncodableValue($value);
        }

        return (string) $value;
    }
}
