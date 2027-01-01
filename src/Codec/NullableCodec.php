<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Codec;

/**
 * Keeps null as null and delegates every other value to the wrapped codec
 */
final readonly class NullableCodec implements Codec
{
    public function __construct(public Codec $codec)
    {
    }

    public function canDecode(mixed $value): bool
    {
        return $value === null || $this->codec->canDecode($value);
    }

    public function canEncode(mixed $value): bool
    {
        return $value === null || $this->codec->canEncode($value);
    }

    public function decode(mixed $value): mixed
    {
        return $value === null ? null : $this->codec->decode($value);
    }

    public function encode(mixed $value): mixed
    {
        return $value === null ? null : $this->codec->encode($value);
    }
}
