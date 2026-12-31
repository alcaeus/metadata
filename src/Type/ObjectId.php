<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type;

use MongoDB\BSON\ObjectId as BSONObjectId;
use MongoDB\Codec\DecodeIfSupported;
use MongoDB\Codec\EncodeIfSupported;
use MongoDB\Exception\UnsupportedValueException;

/** @template-implements Type<BSONObjectId, BSONObjectId> */
final readonly class ObjectId implements Type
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
            throw UnsupportedValueException::invalidDecodableValue($value);
        }

        return $value;
    }

    public function encode(mixed $value): BSONObjectId
    {
        if (! $this->canEncode($value)) {
            throw UnsupportedValueException::invalidEncodableValue($value);
        }

        return $value;
    }
}
