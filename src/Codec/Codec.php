<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Codec;

/**
 * Converts between a stored value and a PHP value
 */
interface Codec
{
    public function canDecode(mixed $value): bool;

    public function decode(mixed $value): mixed;

    public function canEncode(mixed $value): bool;

    public function encode(mixed $value): mixed;
}
