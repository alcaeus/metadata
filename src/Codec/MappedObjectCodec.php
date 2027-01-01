<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Codec;

use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;
use Alcaeus\Metadata\FieldMetadata;
use Alcaeus\Metadata\Format\Format;
use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\ObjectMetadata;

/**
 * Converts between mapped objects and records. The format decides what a record is
 *
 * @template T of object
 */
abstract class MappedObjectCodec implements HydratingCodec
{
    /** @var array<string, Codec> */
    private array $fieldCodecs = [];

    /** @param ObjectMetadata<T> $metadata */
    public function __construct(
        private readonly ObjectMetadata $metadata,
        private readonly Format $format,
        private readonly MetadataRegistry $registry,
    ) {
    }

    abstract protected function hasField(mixed $record, string $name): bool;

    abstract protected function getField(mixed $record, string $name): mixed;

    /** @param array<string, mixed> $fields */
    abstract protected function createRecord(array $fields): mixed;

    /** The name of the field in the record, which a format may change */
    protected function fieldName(FieldMetadata $field, bool $isIdentifier): string
    {
        return $field->fieldName;
    }

    /** @phpstan-assert-if-true T $value */
    public function canEncode(mixed $value): bool
    {
        return $value instanceof $this->metadata->className;
    }

    /** @return T A lazy object that only has its identifier until something else is accessed */
    public function decode(mixed $value): object
    {
        if (! $this->canDecode($value)) {
            throw UnsupportedValue::invalidDecodableValue($value);
        }

        $object = $this->metadata->class->newLazyGhost(
            function (object $object) use ($value): void {
                $this->hydrate($object, $value);
            },
        );

        $identifier = $this->metadata->identifier;
        if ($identifier !== null) {
            $this->decodeField($identifier, $object, $this->getField($value, $this->fieldName($identifier, true)));
        }

        return $object;
    }

    public function encode(mixed $value): mixed
    {
        if (! $this->canEncode($value)) {
            throw UnsupportedValue::invalidEncodableValue($value);
        }

        $fields = [];
        foreach ($this->metadata->fields as $field) {
            $name = $this->fieldName($field, $field === $this->metadata->identifier);
            $fields[$name] = $this->fieldCodec($field)->encode($field->getValue($value));
        }

        return $this->createRecord($fields);
    }

    public function hydrate(object $object, mixed $data): void
    {
        foreach ($this->metadata->fields as $field) {
            if ($field === $this->metadata->identifier) {
                continue;
            }

            $name = $this->fieldName($field, false);
            if (! $this->hasField($data, $name)) {
                continue;
            }

            $this->decodeField($field, $object, $this->getField($data, $name));
        }
    }

    private function decodeField(FieldMetadata $field, object $object, mixed $value): void
    {
        $field->setValue($object, $this->fieldCodec($field)->decode($value));
    }

    /** Built on first use, so that classes can embed themselves or each other */
    private function fieldCodec(FieldMetadata $field): Codec
    {
        return $this->fieldCodecs[$field->propertyName] ??= $this->format->codecFor($field->type, $this->registry);
    }
}
