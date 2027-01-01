<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Tests;

use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\StoreMetadata;
use Alcaeus\Tests\Metadata\Fixtures\TestDocumentA;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(StoreMetadata::class)]
class StoreMetadataTest extends TestCase
{
    public function testProperties(): void
    {
        $objectMetadata = (new MetadataRegistry())->getMetadata(TestDocumentA::class);
        $metadata = new StoreMetadata('users', $objectMetadata);

        self::assertSame('users', $metadata->storeName);
        self::assertSame($objectMetadata, $metadata->objectMetadata);
    }
}
