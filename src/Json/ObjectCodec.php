<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Json;

use Alcaeus\Metadata\Codec\MappedObjectCodec;
use stdClass;

use function array_is_list;
use function array_key_exists;
use function assert;
use function is_array;

/**
 * Stores a mapped object as a JSON object
 *
 * @template T of object
 * @template-extends MappedObjectCodec<T>
 */
final class ObjectCodec extends MappedObjectCodec
{
    public function canDecode(mixed $value): bool
    {
        // json_decode() returns either, depending on its flags
        return $value instanceof stdClass || (is_array($value) && ($value === [] || ! array_is_list($value)));
    }

    protected function hasField(mixed $record, string $name): bool
    {
        assert(is_array($record) || $record instanceof stdClass);

        return array_key_exists($name, (array) $record);
    }

    protected function getField(mixed $record, string $name): mixed
    {
        assert(is_array($record) || $record instanceof stdClass);

        return ((array) $record)[$name] ?? null;
    }

    /** @param array<string, mixed> $fields */
    protected function createRecord(array $fields): stdClass
    {
        return (object) $fields;
    }
}
