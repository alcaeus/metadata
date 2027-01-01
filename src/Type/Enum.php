<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type;

use BackedEnum;
use MongoDB\Codec\DecodeIfSupported;
use MongoDB\Codec\EncodeIfSupported;
use MongoDB\Exception\UnsupportedValueException;
use ReflectionEnum;

/**
 * Stores a backed enum as its backing value
 *
 * @template T of BackedEnum
 * @template-implements LooseType<int|string, T>
 */
final readonly class Enum implements LooseType
{
    /** @use DecodeIfSupported<int|string, T> */
    use DecodeIfSupported;
    /** @use EncodeIfSupported<int|string, T> */
    use EncodeIfSupported;

    private IntType|StringType $backingType;

    /** @param class-string<T> $className */
    public function __construct(private string $className)
    {
        $this->backingType = (string) new ReflectionEnum($className)->getBackingType() === 'int'
            ? new IntType()
            : new StringType();
    }

    public function canDecodeExactly(mixed $value): bool
    {
        return $this->backingType->canDecodeExactly($value) && $this->canDecode($value);
    }

    public function canDecode(mixed $value): bool
    {
        return $this->backingType->canDecode($value)
            && $this->className::tryFrom($this->backingType->decode($value)) !== null;
    }

    public function canEncode(mixed $value): bool
    {
        return $value instanceof $this->className;
    }

    public function decode(mixed $value): BackedEnum
    {
        if (! $this->canDecode($value)) {
            throw UnsupportedValueException::invalidDecodableValue($value);
        }

        return $this->className::from($this->backingType->decode($value));
    }

    public function encode(mixed $value): int|string
    {
        if (! $this->canEncode($value)) {
            throw UnsupportedValueException::invalidEncodableValue($value);
        }

        return $value->value;
    }
}
