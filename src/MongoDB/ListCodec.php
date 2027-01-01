<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\MongoDB;

use Alcaeus\Metadata\Codec\Codec;
use Alcaeus\Metadata\Codec\MixedCodec;
use MongoDB\BSON\PackedArray as BSONPackedArray;
use MongoDB\Codec\DecodeIfSupported;
use MongoDB\Codec\EncodeIfSupported;

use function array_map;
use function array_values;
use function is_array;

final readonly class ListCodec implements Codec
{
    /** @use DecodeIfSupported<BSONPackedArray, array> */
    use DecodeIfSupported;
    /** @use EncodeIfSupported<BSONPackedArray, array> */
    use EncodeIfSupported;

    public function __construct(private Codec $itemCodec = new MixedCodec())
    {
    }

    public function canDecode(mixed $value): bool
    {
        return $value instanceof BSONPackedArray;
    }

    public function canEncode(mixed $value): bool
    {
        return is_array($value);
    }

    /**
     * @param BSONPackedArray $value
     *
     * @return list<mixed>
     */
    public function decode(mixed $value): array
    {
        $items = [];

        foreach ($value as $item) {
            $items[] = $this->itemCodec->decode($item);
        }

        return $items;
    }

    /** @param list<mixed> $value */
    public function encode(mixed $value): BSONPackedArray
    {
        $value = array_map(
            $this->itemCodec->encode(...),
            $value,
        );

        return BSONPackedArray::fromPHP(array_values($value));
    }
}
