<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type;

use MongoDB\BSON\Document as BSONDocument;
use MongoDB\Codec\DecodeIfSupported;
use MongoDB\Codec\EncodeIfSupported;

use function array_map;
use function is_array;

/** @template-implements Type<BSONDocument, array> */
final readonly class Hash implements Type, WrappingType
{
    /** @use DecodeIfSupported<BSONDocument, array> */
    use DecodeIfSupported;
    /** @use EncodeIfSupported<BSONDocument, array> */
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
        return $value instanceof BSONDocument;
    }

    public function canEncode(mixed $value): bool
    {
        return is_array($value);
    }

    /**
     * @param BSONDocument $value
     *
     * @return array<mixed>
     */
    public function decode(mixed $value): array
    {
        $items = [];

        foreach ($value as $key => $item) {
            $items[$key] = $this->itemType->decode($item);
        }

        return $items;
    }

    /** @param array<mixed> $value */
    public function encode(mixed $value): BSONDocument
    {
        $value = array_map(
            $this->itemType->encode(...),
            $value,
        );

        return BSONDocument::fromPHP($value);
    }
}
