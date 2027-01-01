<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Json;

use Alcaeus\Metadata\Codec\Codec;
use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;
use ReflectionClass;
use stdClass;

use function get_object_vars;
use function is_array;

/** Stores the public properties of an object as a JSON object */
final readonly class PlainObjectCodec implements Codec
{
    /** @param class-string $className */
    public function __construct(private string $className)
    {
    }

    /** @phpstan-assert-if-true array<mixed>|stdClass $value */
    public function canDecode(mixed $value): bool
    {
        return is_array($value) || $value instanceof stdClass;
    }

    /** @phpstan-assert-if-true object $value */
    public function canEncode(mixed $value): bool
    {
        return $value instanceof $this->className;
    }

    public function decode(mixed $value): object
    {
        if (! $this->canDecode($value)) {
            throw UnsupportedValue::invalidDecodableValue($value);
        }

        $object = new ReflectionClass($this->className)->newInstanceWithoutConstructor();
        foreach ((array) $value as $key => $propertyValue) {
            $object->$key = $propertyValue;
        }

        return $object;
    }

    public function encode(mixed $value): stdClass
    {
        if (! $this->canEncode($value)) {
            throw UnsupportedValue::invalidEncodableValue($value);
        }

        return (object) get_object_vars($value);
    }
}
