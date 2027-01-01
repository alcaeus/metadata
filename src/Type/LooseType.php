<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type;

/**
 * A type that also decodes values which convert to it without loss, such as a numeric string to an integer
 *
 * @template BSONType
 * @template NativeType
 * @template-extends Type<BSONType, NativeType>
 */
interface LooseType extends Type
{
    /** Whether the value can be decoded without converting it. Used to pick the type in unions */
    public function canDecodeExactly(mixed $value): bool;
}
