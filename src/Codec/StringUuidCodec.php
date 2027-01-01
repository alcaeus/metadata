<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Codec;

use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;
use Symfony\Component\Uid\Uuid;

use function is_string;

/** Stores a UUID from symfony/uid as an RFC 4122 string, for text formats */
final readonly class StringUuidCodec implements Codec
{
    /** @param class-string<Uuid> $uuidClass */
    public function __construct(private string $uuidClass = Uuid::class)
    {
    }

    /** @phpstan-assert-if-true string $value */
    public function canDecode(mixed $value): bool
    {
        return is_string($value) && $this->uuidClass::isValid($value);
    }

    /** @phpstan-assert-if-true Uuid $value */
    public function canEncode(mixed $value): bool
    {
        return $value instanceof $this->uuidClass;
    }

    public function decode(mixed $value): Uuid
    {
        if (! $this->canDecode($value)) {
            throw UnsupportedValue::invalidDecodableValue($value);
        }

        return $this->uuidClass::fromString($value);
    }

    public function encode(mixed $value): string
    {
        if (! $this->canEncode($value)) {
            throw UnsupportedValue::invalidEncodableValue($value);
        }

        return $value->toRfc4122();
    }
}
