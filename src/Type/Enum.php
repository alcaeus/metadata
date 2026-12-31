<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type;

use BackedEnum;
use MongoDB\Codec\DecodeIfSupported;
use MongoDB\Codec\EncodeIfSupported;
use MongoDB\Exception\UnsupportedValueException;
use ReflectionEnum;

use function is_int;
use function is_string;

/**
 * Stores a backed enum as its backing value
 *
 * @template T of BackedEnum
 * @template-implements Type<int|string, T>
 */
final readonly class Enum implements Type
{
    /** @use DecodeIfSupported<int|string, T> */
    use DecodeIfSupported;
    /** @use EncodeIfSupported<int|string, T> */
    use EncodeIfSupported;

    private bool $isIntBacked;

    /** @param class-string<T> $className */
    public function __construct(private string $className)
    {
        $this->isIntBacked = (string) new ReflectionEnum($className)->getBackingType() === 'int';
    }

    public function canDecode(mixed $value): bool
    {
        // tryFrom() would coerce or reject values of the wrong type, so check that first
        return ($this->isIntBacked ? is_int($value) : is_string($value))
            && $this->className::tryFrom($value) !== null;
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

        return $this->className::from($value);
    }

    public function encode(mixed $value): int|string
    {
        if (! $this->canEncode($value)) {
            throw UnsupportedValueException::invalidEncodableValue($value);
        }

        return $value->value;
    }
}
