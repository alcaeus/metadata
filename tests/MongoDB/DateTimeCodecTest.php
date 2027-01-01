<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\MongoDB;

use Alcaeus\Metadata\MongoDB\DateTimeCodec;
use Alcaeus\Tests\Metadata\Fixtures\CustomDateTime;
use DateTime as NativeDateTime;
use DateTimeImmutable;
use DateTimeZone;
use MongoDB\BSON\UTCDateTime;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use stdClass;

use function date_default_timezone_get;
use function date_default_timezone_set;

#[CoversClass(DateTimeCodec::class)]
class DateTimeCodecTest extends TestCase
{
    public function testCanDecodeReturnsTrueForUTCDateTime(): void
    {
        $type = new DateTimeCodec();
        $utcDateTime = new UTCDateTime(1609459200000); // 2021-01-01 00:00:00 UTC

        self::assertTrue($type->canDecode($utcDateTime));
    }

    public function testCanDecodeReturnsFalseForNonUTCDateTime(): void
    {
        $type = new DateTimeCodec();

        self::assertFalse($type->canDecode(new NativeDateTime()));
        self::assertFalse($type->canDecode(new DateTimeImmutable()));
        self::assertFalse($type->canDecode('2021-01-01'));
        self::assertFalse($type->canDecode(1609459200));
        self::assertFalse($type->canDecode(null));
        self::assertFalse($type->canDecode([]));
    }

    public function testCanEncodeReturnsTrueForDateTimeInterface(): void
    {
        $type = new DateTimeCodec();

        self::assertTrue($type->canEncode(new NativeDateTime()));
        self::assertTrue($type->canEncode(new DateTimeImmutable()));
        self::assertTrue($type->canEncode(new CustomDateTime()));
    }

    public function testCanEncodeReturnsFalseForNonDateTimeInterface(): void
    {
        $type = new DateTimeCodec();

        self::assertFalse($type->canEncode('2021-01-01'));
        self::assertFalse($type->canEncode(1609459200));
        self::assertFalse($type->canEncode(null));
        self::assertFalse($type->canEncode([]));
        self::assertFalse($type->canEncode(new stdClass()));
    }

    public function testEncodeWithDefaultClass(): void
    {
        $type = new DateTimeCodec();
        $utcDateTime = new UTCDateTime(1609459200000); // 2021-01-01 00:00:00 UTC

        $result = $type->decode($utcDateTime);

        self::assertInstanceOf(DateTimeImmutable::class, $result);
        self::assertSame('1609459200', $result->format('U'));
    }

    public function testEncodeWithDateTime(): void
    {
        $type = new DateTimeCodec(NativeDateTime::class);
        $utcDateTime = new UTCDateTime(1609459200000); // 2021-01-01 00:00:00 UTC

        $result = $type->decode($utcDateTime);

        self::assertInstanceOf(NativeDateTime::class, $result);
        self::assertSame('1609459200', $result->format('U'));
    }

    public function testEncodeWithDateTimeImmutable(): void
    {
        $type = new DateTimeCodec(DateTimeImmutable::class);
        $utcDateTime = new UTCDateTime(1609459200000); // 2021-01-01 00:00:00 UTC

        $result = $type->decode($utcDateTime);

        self::assertInstanceOf(DateTimeImmutable::class, $result);
        self::assertSame('1609459200', $result->format('U'));
    }

    public function testConstructorWithCustomDateTimeClass(): void
    {
        $type = new DateTimeCodec(CustomDateTime::class);
        $utcDateTime = new UTCDateTime(1609459200000); // 2021-01-01 00:00:00 UTC

        $result = $type->decode($utcDateTime);

        self::assertInstanceOf(CustomDateTime::class, $result);
        self::assertSame('1609459200 [Custom]', $result->format('U'));
    }

    public function testEncodeNativeDateTimeToUTCDateTime(): void
    {
        $type = new DateTimeCodec();
        $dateTime = new NativeDateTime('2021-01-01 12:30:45', new DateTimeZone('UTC'));

        $result = $type->encode($dateTime);

        self::assertInstanceOf(UTCDateTime::class, $result);
        // Compare the actual timestamps by converting to DateTime and checking the timestamp
        self::assertSame($dateTime->getTimestamp(), $result->toDateTime()->getTimestamp());
    }

    public function testEncodeDateTimeImmutableToUTCDateTime(): void
    {
        $type = new DateTimeCodec();
        $dateTime = new DateTimeImmutable('2021-01-01 12:30:45', new DateTimeZone('UTC'));

        $result = $type->encode($dateTime);

        self::assertInstanceOf(UTCDateTime::class, $result);
        self::assertSame($dateTime->getTimestamp(), $result->toDateTime()->getTimestamp());
    }

    public function testEncodeCustomDateTimeToUTCDateTime(): void
    {
        $type = new DateTimeCodec();
        $dateTime = new CustomDateTime('2021-01-01 12:30:45', new DateTimeZone('UTC'));

        $result = $type->encode($dateTime);

        self::assertInstanceOf(UTCDateTime::class, $result);
        self::assertSame($dateTime->getTimestamp(), $result->toDateTime()->getTimestamp());
    }

    public function testDecodeWithMillisecondPrecision(): void
    {
        $type = new DateTimeCodec();
        // 1609459200123 = 2021-01-01 00:00:00.123 UTC
        $utcDateTime = new UTCDateTime(1609459200123);

        $result = $type->decode($utcDateTime);

        self::assertSame('1609459200', $result->format('U'));
        // Check milliseconds are preserved
        $milliseconds = (int) $result->format('v');
        self::assertSame(123, $milliseconds);
    }

    public function testEncodeWithMinimumTimestamp(): void
    {
        $type = new DateTimeCodec();
        // Test with a very early date
        $dateTime = new DateTimeImmutable('1970-01-01 00:00:01', new DateTimeZone('UTC'));

        $result = $type->encode($dateTime);

        self::assertInstanceOf(UTCDateTime::class, $result);
        self::assertSame(1000, $result->toDateTime()->getTimestamp() * 1000);
    }

    public function testDecodeUsesDefaultSystemTimezone(): void
    {
        $previousTimezone = date_default_timezone_get();
        date_default_timezone_set('Indian/Mauritius');

        try {
            $result = (new DateTimeCodec())->decode(new UTCDateTime(1609459200000));
        } finally {
            date_default_timezone_set($previousTimezone);
        }

        self::assertSame('Indian/Mauritius', $result->getTimezone()->getName());
        self::assertSame('2021-01-01 04:00:00', $result->format('Y-m-d H:i:s'));
    }
}
