<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Type;

use Alcaeus\Metadata\Type\ObjectId;
use MongoDB\BSON\ObjectId as BSONObjectId;
use MongoDB\Exception\UnsupportedValueException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ObjectId::class)]
class ObjectIdTest extends TestCase
{
    public function testObjectIdIsPassedThrough(): void
    {
        $type = new ObjectId();
        $objectId = new BSONObjectId();

        self::assertTrue($type->canDecode($objectId));
        self::assertTrue($type->canEncode($objectId));
        self::assertSame($objectId, $type->decode($objectId));
        self::assertSame($objectId, $type->encode($objectId));
    }

    public function testStringIsNotSupported(): void
    {
        $type = new ObjectId();

        self::assertFalse($type->canDecode('507f1f77bcf86cd799439011'));
        self::assertFalse($type->canEncode('507f1f77bcf86cd799439011'));

        $this->expectExceptionObject(UnsupportedValueException::invalidDecodableValue('507f1f77bcf86cd799439011'));
        $type->decode('507f1f77bcf86cd799439011');
    }

    public function testEncodingStringFails(): void
    {
        $this->expectExceptionObject(UnsupportedValueException::invalidEncodableValue('507f1f77bcf86cd799439011'));

        new ObjectId()->encode('507f1f77bcf86cd799439011');
    }
}
