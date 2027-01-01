<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type;

use MongoDB\Codec\DecodeIfSupported;
use MongoDB\Codec\EncodeIfSupported;
use MongoDB\Exception\UnsupportedValueException;

use function in_array;
use function is_bool;

/** @template-implements LooseType<mixed, bool> */
final readonly class BoolType implements LooseType
{
    /** @use DecodeIfSupported<mixed, bool> */
    use DecodeIfSupported;
    /** @use EncodeIfSupported<mixed, bool> */
    use EncodeIfSupported;

    public function canDecodeExactly(mixed $value): bool
    {
        return is_bool($value);
    }

    public function canDecode(mixed $value): bool
    {
        return in_array($value, [true, false, 0, 1, '0', '1', 'true', 'false'], true);
    }

    public function canEncode(mixed $value): bool
    {
        return is_bool($value);
    }

    public function decode(mixed $value): bool
    {
        if (! $this->canDecode($value)) {
            throw UnsupportedValueException::invalidDecodableValue($value);
        }

        return $value === true || $value === 1 || $value === '1' || $value === 'true';
    }

    public function encode(mixed $value): bool
    {
        if (! $this->canEncode($value)) {
            throw UnsupportedValueException::invalidEncodableValue($value);
        }

        return $value;
    }
}
