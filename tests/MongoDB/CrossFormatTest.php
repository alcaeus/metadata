<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\MongoDB;

use Alcaeus\Metadata\Json\JsonFormat;
use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\MongoDB\MongoDBFormat;
use Alcaeus\Metadata\StoreMetadata;
use Alcaeus\Tests\Metadata\Fixtures\Account;
use Alcaeus\Tests\Metadata\Fixtures\Author;
use MongoDB\BSON\Binary;
use MongoDB\BSON\Document as BSONDocument;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

use function assert;

#[CoversNothing]
class CrossFormatTest extends TestCase
{
    public function testTheSameClassCanBeUsedInAnotherFormat(): void
    {
        $registry = new MetadataRegistry();
        $registry->addStore(new StoreMetadata('accounts', Account::class, new JsonFormat()));
        $registry->addStore(new StoreMetadata('mongo_accounts', Account::class, new MongoDBFormat()));
        $registry->addStore(new StoreMetadata('authors', Author::class, new JsonFormat()));

        $account = $registry->getCodec('accounts')->decode(['id' => '6f1a2c54-0b7e-4a8e-9b3d-5c2f1e8d7a10', 'author' => 5]);

        $document = $registry->getCodec('mongo_accounts')->encode($account);

        assert($document instanceof BSONDocument);
        self::assertInstanceOf(Binary::class, $document->get('_id'));
        // The reference is stored as the referencing object is, not as the target store is
        self::assertSame(5, $document->get('author'));
    }
}
