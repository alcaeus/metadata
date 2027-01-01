<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\MongoDB;

use Alcaeus\Metadata\Codec\Codec;
use Alcaeus\Metadata\Format\BaseFormat;
use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\ObjectMetadata;
use Alcaeus\Metadata\Type\ReferenceType;
use MongoDB\BSON\ObjectId;

/** Stores values as BSON */
final class MongoDBFormat extends BaseFormat
{
    public function __construct()
    {
        $this->register(ObjectId::class, new ObjectIdCodec());
    }

    protected function dateTimeCodec(string $className): Codec
    {
        return new DateTimeCodec($className);
    }

    protected function uuidCodec(string $className): Codec
    {
        return new BinaryUuidCodec($className);
    }

    protected function listCodec(Codec $itemCodec): Codec
    {
        return new ListCodec($itemCodec);
    }

    protected function mapCodec(Codec $itemCodec): Codec
    {
        return new MapCodec($itemCodec);
    }

    protected function mappedObjectCodec(ObjectMetadata $metadata, MetadataRegistry $registry): Codec
    {
        return new ObjectCodec($metadata, $this, $registry);
    }

    protected function plainObjectCodec(string $className): Codec
    {
        return new PlainObjectCodec($className);
    }

    protected function referenceCodec(ReferenceType $type, MetadataRegistry $registry): Codec
    {
        $codec = parent::referenceCodec($type, $registry);

        return $type instanceof DbReferenceType
            ? new DbRefCodec($type->store, $codec)
            : $codec;
    }
}
