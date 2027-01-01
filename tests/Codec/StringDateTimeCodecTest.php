<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Codec;

use Alcaeus\Metadata\Codec\StringDateTimeCodec;
use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;
use DateTime;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(StringDateTimeCodec::class)]
class StringDateTimeCodecTest extends TestCase
{
    /** @return iterable<string, array{mixed}> */
    public static function provideInvalidValues(): iterable
    {
        yield 'not a string' => [1];
        yield 'not a date' => ['tomorrow'];
        yield 'date only' => ['2025-03-04'];
        yield 'nonexistent day' => ['2025-02-30T00:00:00Z'];
        yield 'no offset' => ['2025-03-04T05:06:07'];
        yield 'month 13' => ['2025-13-04T05:06:07Z'];
        yield 'hour 24' => ['2025-03-04T24:00:00Z'];
        yield 'offset out of range' => ['2025-03-04T05:06:07+24:00'];
        yield 'offset without colon' => ['2025-03-04T05:06:07+0100'];
        yield 'trailing newline' => ["2025-03-04T05:06:07Z\n"];
    }

    #[DataProvider('provideInvalidValues')]
    public function testInvalidValuesAreRejected(mixed $value): void
    {
        self::assertFalse((new StringDateTimeCodec())->canDecode($value));

        $this->expectException(UnsupportedValue::class);
        (new StringDateTimeCodec())->decode($value);
    }

    public function testOnlyItsOwnTypeCanBeEncoded(): void
    {
        self::assertFalse((new StringDateTimeCodec())->canEncode('value'));

        $this->expectException(UnsupportedValue::class);
        (new StringDateTimeCodec())->encode('value');
    }

    public function testOffsetAndMicrosecondsSurviveARoundTrip(): void
    {
        $codec = new StringDateTimeCodec(DateTime::class);
        $date = $codec->decode('2025-03-04T05:06:07.123456-05:00');

        self::assertInstanceOf(DateTime::class, $date);
        self::assertSame('2025-03-04T05:06:07.123456-05:00', $codec->encode($date));
        self::assertSame(
            '2025-03-04T05:06:07.000000+00:00',
            $codec->encode(new DateTimeImmutable('2025-03-04T05:06:07Z')),
        );
    }
}
