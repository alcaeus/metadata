<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Codec;

use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;

use function array_any;
use function array_values;

final readonly class UnionCodec implements Codec
{
    /** @var list<Codec> */
    public array $codecs;

    public function __construct(Codec ...$codecs)
    {
        $this->codecs = array_values($codecs);
    }

    public function canDecode(mixed $value): bool
    {
        return array_any($this->codecs, static fn (Codec $codec) => $codec->canDecode($value));
    }

    public function canEncode(mixed $value): bool
    {
        return array_any($this->codecs, static fn (Codec $codec) => $codec->canEncode($value));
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
        foreach ($this->codecs as $codec) {
            if ($codec instanceof LooseCodec ? $codec->canDecodeExactly($value) : $codec->canDecode($value)) {
                return $codec->decode($value);
            }
        }

        foreach ($this->codecs as $codec) {
            if ($codec->canDecode($value)) {
                return $codec->decode($value);
            }
        }

        throw UnsupportedValue::invalidDecodableValue($value);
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
        foreach ($this->codecs as $codec) {
            if ($codec->canEncode($value)) {
                return $codec->encode($value);
            }
        }

        throw UnsupportedValue::invalidEncodableValue($value);
    }
}
