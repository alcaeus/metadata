<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Codec;

/**
 * A codec that also decodes values which convert without loss, such as a numeric string to an integer
 */
interface LooseCodec extends Codec
{
    /** Whether the value can be decoded without converting it. Used to pick the codec in unions */
    public function canDecodeExactly(mixed $value): bool;
}
