<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\MongoDB;

use Alcaeus\Metadata\Codec\Codec;
use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;
use MongoDB\BSON\Binary;
use Symfony\Component\Uid\Uuid;

/** Stores a UUID from symfony/uid as binary data with the UUID subtype */
final readonly class BinaryUuidCodec implements Codec
{
    /** @param class-string<Uuid> $uuidClass */
    public function __construct(private string $uuidClass = Uuid::class)
    {
    }

    /** @phpstan-assert-if-true Binary $value */
    public function canDecode(mixed $value): bool
    {
        if (! $value instanceof Binary || $value->getType() !== Binary::TYPE_UUID) {
            return false;
        }

        // A subclass only accepts its own version
        return $this->uuidClass::isValid(Uuid::fromBinary($value->getData())->toRfc4122());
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

        return $this->uuidClass::fromBinary($value->getData());
    }

    public function encode(mixed $value): Binary
    {
        if (! $this->canEncode($value)) {
            throw UnsupportedValue::invalidEncodableValue($value);
        }

        return new Binary($value->toBinary(), Binary::TYPE_UUID);
    }
}
