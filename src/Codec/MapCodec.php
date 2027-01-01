<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Json;

use Alcaeus\Metadata\Codec\Codec;
use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;
use stdClass;

use function array_map;
use function is_array;

/** Maps are JSON objects, so that an empty map isn't written as an empty list */
final readonly class MapCodec implements Codec
{
    public function __construct(private Codec $itemCodec)
    {
    }

    /** @phpstan-assert-if-true array<mixed>|stdClass $value */
    public function canDecode(mixed $value): bool
    {
        return is_array($value) || $value instanceof stdClass;
    }

    /** @phpstan-assert-if-true array<mixed> $value */
    public function canEncode(mixed $value): bool
    {
        return is_array($value);
    }

    /** @return array<mixed> */
    public function decode(mixed $value): array
    {
        if (! $this->canDecode($value)) {
            throw UnsupportedValue::invalidDecodableValue($value);
        }

        return array_map($this->itemCodec->decode(...), (array) $value);
    }

    public function encode(mixed $value): stdClass
    {
        if (! $this->canEncode($value)) {
            throw UnsupportedValue::invalidEncodableValue($value);
        }

        return (object) array_map($this->itemCodec->encode(...), $value);
    }
}
