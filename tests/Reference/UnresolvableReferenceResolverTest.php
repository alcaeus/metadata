<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Reference;

use Alcaeus\Metadata\Exception\Reference\ReferenceNotResolvable;
use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\MongoDB\MongoDBFormat;
use Alcaeus\Metadata\Reference\UnresolvableReferenceResolver;
use Alcaeus\Metadata\StoreMetadata;
use Alcaeus\Tests\Metadata\Fixtures\Author;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(UnresolvableReferenceResolver::class)]
#[CoversClass(ReferenceNotResolvable::class)]
class UnresolvableReferenceResolverTest extends TestCase
{
    public function testOnlyTheIdentifierCanBeAccessed(): void
    {
        $store = new StoreMetadata('authors', Author::class, new MongoDBFormat());
        $author = (new UnresolvableReferenceResolver())->getReference($store, 5, new MetadataRegistry());

        self::assertSame(5, $author->id);

        $this->expectException(ReferenceNotResolvable::class);
        $author->name;
    }
}
