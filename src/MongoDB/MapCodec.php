<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\MongoDB;

use Alcaeus\Metadata\Codec\Codec;
use Alcaeus\Metadata\Codec\MixedCodec;
use MongoDB\BSON\Document as BSONDocument;
use MongoDB\Codec\DecodeIfSupported;
use MongoDB\Codec\EncodeIfSupported;

use function array_map;
use function is_array;

final readonly class MapCodec implements Codec
{
    /** @use DecodeIfSupported<BSONDocument, array> */
    use DecodeIfSupported;
    /** @use EncodeIfSupported<BSONDocument, array> */
    use EncodeIfSupported;

    public function __construct(private Codec $itemCodec = new MixedCodec())
    {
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
            $items[$key] = $this->itemCodec->decode($item);
        }

        return $items;
    }

    /** @param array<mixed> $value */
    public function encode(mixed $value): BSONDocument
    {
        $value = array_map(
            $this->itemCodec->encode(...),
            $value,
        );

        return BSONDocument::fromPHP($value);
    }
}
