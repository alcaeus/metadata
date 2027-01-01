<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata;

use Alcaeus\Metadata\Exception\Store\DuplicateStore;
use Alcaeus\Metadata\Exception\Store\UnknownStore;
use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\MongoDB\MongoDBFormat;
use Alcaeus\Metadata\MongoDB\ObjectCodec;
use Alcaeus\Metadata\StoreMetadata;
use Alcaeus\Tests\Metadata\Fixtures\TestDocumentA;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(StoreMetadata::class)]
#[CoversClass(MetadataRegistry::class)]
#[CoversClass(DuplicateStore::class)]
#[CoversClass(UnknownStore::class)]
class StoreMetadataTest extends TestCase
{
    public function testStoresAreRegisteredByName(): void
    {
        $registry = new MetadataRegistry();
        $users = new StoreMetadata('users', TestDocumentA::class, new MongoDBFormat());
        $archive = new StoreMetadata('archived_users', TestDocumentA::class, new MongoDBFormat());
        $registry->addStore($users);
        $registry->addStore($archive);

        self::assertSame($users, $registry->getStore('users'));
        self::assertSame($archive, $registry->getStore('archived_users'));
        self::assertInstanceOf(ObjectCodec::class, $registry->getCodec('users'));
    }

    public function testStoreNamesAreUnique(): void
    {
        $registry = new MetadataRegistry();
        $registry->addStore(new StoreMetadata('users', TestDocumentA::class, new MongoDBFormat()));

        $this->expectException(DuplicateStore::class);
        $registry->addStore(new StoreMetadata('users', TestDocumentA::class, new MongoDBFormat()));
    }

    public function testUnknownStore(): void
    {
        $this->expectException(UnknownStore::class);
        (new MetadataRegistry())->getStore('users');
    }
}
