<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Codec;

use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;
use DateTime;
use DateTimeImmutable;
use DateTimeInterface;

use function checkdate;
use function is_string;
use function preg_match;

/**
 * Stores dates as RFC 3339 strings with microseconds, for text formats
 *
 * The UTC offset is kept, the name of the timezone is not.
 */
final readonly class StringDateTimeCodec implements Codec
{
    private const string FORMAT = 'Y-m-d\TH:i:s.uP';

    /** RFC 3339. It can't tell whether a day exists in its month, which checkdate() does */
    private const string PATTERN = '/^(?<year>\d{4})-(?<month>\d\d)-(?<day>\d\d)'
        . 'T(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d(?:\.\d{1,6})?'
        . '(?:Z|[+-](?:[01]\d|2[0-3]):[0-5]\d)$/D';

    /** @param class-string<DateTime|DateTimeImmutable> $dateTimeClass */
    public function __construct(private string $dateTimeClass = DateTimeImmutable::class)
    {
    }

    /**
     * Validates without creating a date, as unions call this before deciding on a codec
     *
     * @phpstan-assert-if-true string $value
     */
    public function canDecode(mixed $value): bool
    {
        return is_string($value)
            && preg_match(self::PATTERN, $value, $parts) === 1
            && checkdate((int) $parts['month'], (int) $parts['day'], (int) $parts['year']);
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

        return $this->dateTimeClass::createFromInterface(new DateTimeImmutable($value));
    }

    public function encode(mixed $value): string
    {
        if (! $this->canEncode($value)) {
            throw UnsupportedValue::invalidEncodableValue($value);
        }

        return $value->format(self::FORMAT);
    }
}
