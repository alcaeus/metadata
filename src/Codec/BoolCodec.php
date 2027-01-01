<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Codec;

use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;

use function in_array;
use function is_bool;

final readonly class BoolCodec implements LooseCodec
{
    public function canDecodeExactly(mixed $value): bool
    {
        return is_bool($value);
    }

    /** @phpstan-assert-if-true bool|int|string $value */
    public function canDecode(mixed $value): bool
    {
        return in_array($value, [true, false, 0, 1, '0', '1', 'true', 'false'], true);
    }

    /** @phpstan-assert-if-true bool $value */
    public function canEncode(mixed $value): bool
    {
        return is_bool($value);
    }

    public function decode(mixed $value): bool
    {
        if (! $this->canDecode($value)) {
            throw UnsupportedValue::invalidDecodableValue($value);
        }

        return $value === true || $value === 1 || $value === '1' || $value === 'true';
    }

    public function encode(mixed $value): bool
    {
        if (! $this->canEncode($value)) {
            throw UnsupportedValue::invalidEncodableValue($value);
        }

        return $value;
    }
}
