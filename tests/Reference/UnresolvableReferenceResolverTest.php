<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Reference;

use Alcaeus\Metadata\CollectionMetadata;
use Alcaeus\Metadata\DocumentMetadataStore;
use Alcaeus\Metadata\Exception\Reference\ReferenceNotResolvable;
use Alcaeus\Metadata\Reference\UnresolvableReferenceResolver;
use Alcaeus\Tests\Metadata\Fixtures\Author;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(UnresolvableReferenceResolver::class)]
#[CoversClass(ReferenceNotResolvable::class)]
class UnresolvableReferenceResolverTest extends TestCase
{
    public function testOnlyTheIdentifierCanBeAccessed(): void
    {
        $collection = new CollectionMetadata('authors', (new DocumentMetadataStore())->getMetadata(Author::class));
        $author = (new UnresolvableReferenceResolver())->getReference($collection, 5);

        self::assertSame(5, $author->id);

        $this->expectException(ReferenceNotResolvable::class);
        $author->name;
    }
}
