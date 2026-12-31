<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type;

use MongoDB\Codec\DecodeIfSupported;
use MongoDB\Codec\EncodeIfSupported;

/**
 * Keeps null as null and delegates every other value to the wrapped type
 *
 * @template-implements Type<mixed, mixed>
 */
final readonly class Nullable implements Type, WrappingType
{
    /** @use DecodeIfSupported<mixed, mixed> */
    use DecodeIfSupported;
    /** @use EncodeIfSupported<mixed, mixed> */
    use EncodeIfSupported;

    /** @param Type<*, *> $type */
    public function __construct(public Type $type)
    {
    }

    /** @return list<Type<*, *>> */
    public function getWrappedTypes(): array
    {
        return [$this->type];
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
