<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\MongoDB;

use Alcaeus\Metadata\Codec\Codec;
use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;
use MongoDB\BSON\ObjectId as BSONObjectId;
use MongoDB\Codec\DecodeIfSupported;
use MongoDB\Codec\EncodeIfSupported;

final readonly class ObjectIdCodec implements Codec
{
    /** @use DecodeIfSupported<BSONObjectId, BSONObjectId> */
    use DecodeIfSupported;
    /** @use EncodeIfSupported<BSONObjectId, BSONObjectId> */
    use EncodeIfSupported;

    public function canDecode(mixed $value): bool
    {
        return $value instanceof BSONObjectId;
    }

    public function canEncode(mixed $value): bool
    {
        return $value instanceof BSONObjectId;
    }

    public function decode(mixed $value): BSONObjectId
    {
        if (! $this->canDecode($value)) {
            throw UnsupportedValue::invalidDecodableValue($value);
        }

        return $value;
    }

    public function encode(mixed $value): BSONObjectId
    {
        if (! $this->canEncode($value)) {
            throw UnsupportedValue::invalidEncodableValue($value);
        }

        return $value;
    }
}
