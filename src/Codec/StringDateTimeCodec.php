<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Codec;

use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;
use DateTime;
use DateTimeImmutable;
use DateTimeInterface;

use function assert;
use function is_string;

/**
 * Stores dates as RFC 3339 strings with microseconds, for text formats
 *
 * The UTC offset is kept, the name of the timezone is not.
 */
final readonly class StringDateTimeCodec implements Codec
{
    private const string FORMAT = 'Y-m-d\TH:i:s.uP';

    /** @param class-string<DateTime|DateTimeImmutable> $dateTimeClass */
    public function __construct(private string $dateTimeClass = DateTimeImmutable::class)
    {
    }

    /** @phpstan-assert-if-true string $value */
    public function canDecode(mixed $value): bool
    {
        return is_string($value) && $this->parse($value) !== null;
    }

    /** @phpstan-assert-if-true DateTimeInterface $value */
    public function canEncode(mixed $value): bool
    {
        return $value instanceof DateTimeInterface;
    }

    public function decode(mixed $value): DateTime|DateTimeImmutable
    {
        if (! $this->canDecode($value)) {
            throw UnsupportedValue::invalidDecodableValue($value);
        }

        $date = $this->parse($value);
        assert($date !== null);

        return $this->dateTimeClass::createFromInterface($date);
    }

    public function encode(mixed $value): string
    {
        if (! $this->canEncode($value)) {
            throw UnsupportedValue::invalidEncodableValue($value);
        }

        return $value->format(self::FORMAT);
    }

    /** Returns null for anything that isn't an RFC 3339 date, including ones that don't exist, such as 30 February */
    private function parse(string $value): ?DateTimeImmutable
    {
        foreach ([self::FORMAT, 'Y-m-d\TH:i:sP'] as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $value);
            if ($date !== false && DateTimeImmutable::getLastErrors() === false) {
                return $date;
            }
        }

        return null;
    }
}
