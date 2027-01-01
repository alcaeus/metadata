<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Json;

use Alcaeus\Metadata\Codec\Codec;
use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;

use function array_is_list;
use function array_map;
use function array_values;
use function is_array;

final readonly class ListCodec implements Codec
{
    public function __construct(private Codec $itemCodec)
    {
    }

    /** @phpstan-assert-if-true list<mixed> $value */
    public function canDecode(mixed $value): bool
    {
        return is_array($value) && array_is_list($value);
    }

    /** @phpstan-assert-if-true array<mixed> $value */
    public function canEncode(mixed $value): bool
    {
        return is_array($value);
    }

    /** @return list<mixed> */
    public function decode(mixed $value): array
    {
        if (! $this->canDecode($value)) {
            throw UnsupportedValue::invalidDecodableValue($value);
        }

        return array_map($this->itemCodec->decode(...), $value);
    }

    /** @return list<mixed> */
    public function encode(mixed $value): array
    {
        if (! $this->canEncode($value)) {
            throw UnsupportedValue::invalidEncodableValue($value);
        }

        return array_values(array_map($this->itemCodec->encode(...), $value));
    }
}
