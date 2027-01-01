<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Codec;

use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;
use BackedEnum;

use function assert;
use function is_int;
use function is_string;

/**
 * Stores a backed enum as its backing value
 *
 * @template T of BackedEnum
 */
final readonly class EnumCodec implements LooseCodec
{
    /**
     * @param class-string<T> $className
     * @param LooseCodec      $backingCodec The codec of the format for the backing type
     */
    public function __construct(private string $className, private LooseCodec $backingCodec)
    {
    }

    public function canDecodeExactly(mixed $value): bool
    {
        return $this->backingCodec->canDecodeExactly($value) && $this->canDecode($value);
    }

    public function canDecode(mixed $value): bool
    {
        return $this->backingCodec->canDecode($value)
            && $this->className::tryFrom($this->backingValue($value)) !== null;
    }

    /** @phpstan-assert-if-true T $value */
    public function canEncode(mixed $value): bool
    {
        return $value instanceof $this->className;
    }

    public function decode(mixed $value): BackedEnum
    {
        if (! $this->canDecode($value)) {
            throw UnsupportedValue::invalidDecodableValue($value);
        }

        return $this->className::from($this->backingValue($value));
    }

    public function encode(mixed $value): mixed
    {
        if (! $this->canEncode($value)) {
            throw UnsupportedValue::invalidEncodableValue($value);
        }

        return $this->backingCodec->encode($value->value);
    }

    private function backingValue(mixed $value): int|string
    {
        $backingValue = $this->backingCodec->decode($value);
        assert(is_int($backingValue) || is_string($backingValue));

        return $backingValue;
    }
}
