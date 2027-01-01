<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Codec;

use Alcaeus\Metadata\Codec\MappedObjectCodec;
use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;
use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\MongoDB\MongoDBFormat;
use Alcaeus\Tests\Metadata\Fixtures\TestDocumentA;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

use function array_key_exists;
use function assert;
use function is_array;

/** Tests what a format gets from the base class, with plain arrays as records */
#[CoversClass(MappedObjectCodec::class)]
#[CoversClass(UnsupportedValue::class)]
class MappedObjectCodecTest extends TestCase
{
    public function testRecordsUseTheMappedFieldNames(): void
    {
        $codec = $this->createCodec();
        $record = ['id' => 1, 'notes' => 'Hi', 'fullName' => 'Ada'];

        $object = $codec->decode($record);

        self::assertInstanceOf(TestDocumentA::class, $object);
        self::assertSame('Ada', $object->name);
        self::assertEquals($record, $codec->encode($object));
    }

    public function testInvalidRecordsCannotBeDecoded(): void
    {
        $this->expectException(UnsupportedValue::class);
        $this->createCodec()->decode('not a record');
    }

    public function testOtherValuesCannotBeEncoded(): void
    {
        $this->expectException(UnsupportedValue::class);
        $this->createCodec()->encode('not an object');
    }

    /** @return MappedObjectCodec<TestDocumentA> */
    private function createCodec(): MappedObjectCodec
    {
        $registry = new MetadataRegistry();

        return new class ($registry->getMetadata(TestDocumentA::class), new MongoDBFormat(), $registry) extends MappedObjectCodec {
            public function canDecode(mixed $value): bool
            {
                return is_array($value);
            }

            protected function hasField(mixed $record, string $name): bool
            {
                assert(is_array($record));

                return array_key_exists($name, $record);
            }

            protected function getField(mixed $record, string $name): mixed
            {
                assert(is_array($record));

                return $record[$name];
            }

            /**
             * @param array<string, mixed> $fields
             *
             * @return array<string, mixed>
             */
            protected function createRecord(array $fields): array
            {
                return $fields;
            }
        };
    }
}
