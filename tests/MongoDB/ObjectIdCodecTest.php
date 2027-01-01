<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\MongoDB;

use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;
use Alcaeus\Metadata\MongoDB\ObjectIdCodec;
use MongoDB\BSON\ObjectId as BSONObjectId;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ObjectIdCodec::class)]
class ObjectIdCodecTest extends TestCase
{
    public function testObjectIdIsPassedThrough(): void
    {
        $type = new ObjectIdCodec();
        $objectId = new BSONObjectId();

        self::assertTrue($type->canDecode($objectId));
        self::assertTrue($type->canEncode($objectId));
        self::assertSame($objectId, $type->decode($objectId));
        self::assertSame($objectId, $type->encode($objectId));
    }

    public function testStringIsNotSupported(): void
    {
        $type = new ObjectIdCodec();

        self::assertFalse($type->canDecode('507f1f77bcf86cd799439011'));
        self::assertFalse($type->canEncode('507f1f77bcf86cd799439011'));

        $this->expectExceptionObject(UnsupportedValue::invalidDecodableValue('507f1f77bcf86cd799439011'));
        $type->decode('507f1f77bcf86cd799439011');
    }

    public function testEncodingStringFails(): void
    {
        $this->expectExceptionObject(UnsupportedValue::invalidEncodableValue('507f1f77bcf86cd799439011'));

        new ObjectIdCodec()->encode('507f1f77bcf86cd799439011');
    }
}
