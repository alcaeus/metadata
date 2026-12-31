<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type;

use MongoDB\BSON\PackedArray as BSONPackedArray;
use MongoDB\Codec\DecodeIfSupported;
use MongoDB\Codec\EncodeIfSupported;

use function array_map;
use function array_values;
use function is_array;

/** @template-implements Type<BSONPackedArray, array> */
final readonly class PackedArray implements Type, WrappingType
{
    /** @use DecodeIfSupported<BSONPackedArray, array> */
    use DecodeIfSupported;
    /** @use EncodeIfSupported<BSONPackedArray, array> */
    use EncodeIfSupported;

    /** @param Type<*, *> $itemType */
    public function __construct(private Type $itemType = new Raw())
    {
    }

    /** @return list<Type<*, *>> */
    public function getWrappedTypes(): array
    {
        return [$this->itemType];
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
            $items[] = $this->itemType->decode($item);
        }

        return $items;
    }

    /** @param list<mixed> $value */
    public function encode(mixed $value): BSONPackedArray
    {
        $value = array_map(
            $this->itemType->encode(...),
            $value,
        );

        return BSONPackedArray::fromPHP(array_values($value));
    }
}
