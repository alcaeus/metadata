<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Tests;

use Alcaeus\Metadata\CollectionMetadata;
use Alcaeus\Metadata\DocumentMetadataStore;
use Alcaeus\Tests\Metadata\Fixtures\TestDocumentA;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CollectionMetadata::class)]
class CollectionMetadataTest extends TestCase
{
    public function testProperties(): void
    {
        $documentMetadata = (new DocumentMetadataStore())->getMetadata(TestDocumentA::class);
        $metadata = new CollectionMetadata('users', $documentMetadata);

        self::assertSame('users', $metadata->collectionName);
        self::assertSame($documentMetadata, $metadata->documentMetadata);
    }
}
