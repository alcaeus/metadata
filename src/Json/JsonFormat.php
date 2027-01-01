<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Json;

use Alcaeus\Metadata\Codec\Codec;
use Alcaeus\Metadata\Codec\StringDateTimeCodec;
use Alcaeus\Metadata\Format\BaseFormat;
use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\ObjectMetadata;

/**
 * Stores values as JSON
 *
 * Codecs work with the values of json_decode() and json_encode(); reading and writing the text is up to the caller.
 */
final class JsonFormat extends BaseFormat
{
    protected function dateTimeCodec(string $className): Codec
    {
        return new StringDateTimeCodec($className);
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
}
