<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type;

use MongoDB\Codec\DecodeIfSupported;
use MongoDB\Codec\EncodeIfSupported;

/**
 * Keeps null as null and delegates every other value to the wrapped type
 *
 * @template BSONType
 * @template NativeType
 * @template-implements Type<BSONType|null, NativeType|null>
 */
final readonly class Nullable implements Type
{
    /** @use DecodeIfSupported<BSONType|null, NativeType|null> */
    use DecodeIfSupported;
    /** @use EncodeIfSupported<BSONType|null, NativeType|null> */
    use EncodeIfSupported;

    /** @param Type<BSONType, NativeType> $type */
    public function __construct(public Type $type)
    {
    }

    public function canDecode(mixed $value): bool
    {
        return $value === null || $this->type->canDecode($value);
    }

    public function canEncode(mixed $value): bool
    {
        return $value === null || $this->type->canEncode($value);
    }

    public function decode(mixed $value): mixed
    {
        return $value === null ? null : $this->type->decode($value);
    }

    public function encode(mixed $value): mixed
    {
        return $value === null ? null : $this->type->encode($value);
    }
}
