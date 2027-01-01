<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\MongoDB;

use Alcaeus\Metadata\Codec\Codec;
use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;
use MongoDB\BSON\Document;

/**
 * Stores a reference as a DBRef. Referencing another database is not supported
 */
final readonly class DbRefCodec implements Codec
{
    /** @param Codec $identifierCodec Converts between the "$id" and the referenced object */
    public function __construct(
        private string $store,
        private Codec $identifierCodec,
    ) {
    }

    /** @phpstan-assert-if-true Document $value */
    public function canDecode(mixed $value): bool
    {
        return $value instanceof Document
            && $value->has('$ref')
            && $value->get('$ref') === $this->store
            && $value->has('$id')
            && ! $value->has('$db')
            && $this->identifierCodec->canDecode($value->get('$id'));
    }

    public function decode(mixed $value): mixed
    {
        if (! $this->canDecode($value)) {
            throw UnsupportedValue::invalidDecodableValue($value);
        }

        return $this->identifierCodec->decode($value->get('$id'));
    }

    public function canEncode(mixed $value): bool
    {
        return $this->identifierCodec->canEncode($value);
    }

    public function encode(mixed $value): Document
    {
        return Document::fromPHP([
            '$ref' => $this->store,
            '$id' => $this->identifierCodec->encode($value),
        ]);
    }
}
