<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Codec;

final readonly class MixedCodec implements Codec
{
    public function canDecode(mixed $value): bool
    {
        return true;
    }

    public function canEncode(mixed $value): bool
    {
        return true;
    }

    /**
     * @param T $value
     *
     * @return T
     *
     * @template T
     */
    public function decode(mixed $value): mixed
    {
        return $value;
    }

    /**
     * @param T $value
     *
     * @return T
     *
     * @template T
     */
    public function encode(mixed $value): mixed
    {
        return $value;
    }
}
