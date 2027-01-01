<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type;

use MongoDB\Codec\DecodeIfSupported;
use MongoDB\Codec\EncodeIfSupported;
use MongoDB\Exception\UnsupportedValueException;

use function array_any;
use function array_values;

/** @template-implements Type<mixed, mixed> */
final readonly class Union implements Type, WrappingType
{
    /** @use DecodeIfSupported<mixed, mixed> */
    use DecodeIfSupported;
    /** @use EncodeIfSupported<mixed, mixed> */
    use EncodeIfSupported;

    /** @var list<Type<*, *>> */
    public array $types;

    /** @param Type<*, *> ...$types */
    public function __construct(Type ...$types)
    {
        $this->types = array_values($types);
    }

    /** @return list<Type<*, *>> */
    public function getWrappedTypes(): array
    {
        return $this->types;
    }

    public function canDecode(mixed $value): bool
    {
        return array_any($this->types, static fn (Type $type) => $type->canDecode($value));
    }

    public function canEncode(mixed $value): bool
    {
        return array_any($this->types, static fn (Type $type) => $type->canEncode($value));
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
        // A type that takes the value as it is wins over one that would have to convert it
        foreach ($this->types as $type) {
            if ($type instanceof LooseType ? $type->canDecodeExactly($value) : $type->canDecode($value)) {
                return $type->decode($value);
            }
        }

        foreach ($this->types as $type) {
            if ($type->canDecode($value)) {
                return $type->decode($value);
            }
        }

        throw UnsupportedValueException::invalidDecodableValue($value);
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
        foreach ($this->types as $type) {
            if ($type->canEncode($value)) {
                return $type->encode($value);
            }
        }

        throw UnsupportedValueException::invalidEncodableValue($value);
    }
}
