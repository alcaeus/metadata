<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Codec;

use Alcaeus\Metadata\Codec\ReferenceCodec;
use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;
use Alcaeus\Metadata\Exception\Reference\MissingIdentifier;
use Alcaeus\Metadata\Exception\Reference\NotReferenceable;
use Alcaeus\Metadata\Exception\Store\StoreClassMismatch;
use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\MongoDB\MongoDBFormat;
use Alcaeus\Metadata\Reference\ReferenceResolver;
use Alcaeus\Metadata\Reference\UnresolvableReferenceResolver;
use Alcaeus\Metadata\StoreMetadata;
use Alcaeus\Metadata\Type\ReferenceType;
use Alcaeus\Tests\Metadata\Fixtures\Author;
use Alcaeus\Tests\Metadata\Fixtures\DocumentWithoutId;
use Alcaeus\Tests\Metadata\Fixtures\NullableIdentifier;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use stdClass;

#[CoversClass(ReferenceCodec::class)]
#[CoversClass(MissingIdentifier::class)]
#[CoversClass(NotReferenceable::class)]
#[CoversClass(StoreClassMismatch::class)]
class ReferenceCodecTest extends TestCase
{
    private ReferenceCodec $codec;

    protected function setUp(): void
    {
        $this->codec = $this->createCodec(Author::class);
    }

    public function testDecodeCreatesUnloadedObject(): void
    {
        $author = $this->codec->decode(5);

        self::assertInstanceOf(Author::class, $author);
        self::assertSame(5, $author->id);
        self::assertTrue((new ReflectionClass(Author::class))->isUninitializedLazyObject($author));
    }

    public function testTheResolverReceivesThePhpValueOfTheIdentifier(): void
    {
        $resolver = $this->createMock(ReferenceResolver::class);
        $resolver->expects(self::once())
            ->method('getReference')
            ->with(self::anything(), self::identicalTo(5))
            ->willReturn(new Author());

        $this->createCodec(Author::class, $resolver)->decode('5');
    }

    public function testEncodingDoesNotLoadTheObject(): void
    {
        self::assertSame(5, $this->codec->encode($this->codec->decode(5)));
    }

    public function testInvalidIdentifierCannotBeDecoded(): void
    {
        self::assertFalse($this->codec->canDecode('five'));

        $this->expectException(UnsupportedValue::class);
        $this->codec->decode('five');
    }

    public function testOnlyObjectsOfTheTargetClassCanBeEncoded(): void
    {
        self::assertFalse($this->codec->canEncode(new stdClass()));

        $this->expectException(UnsupportedValue::class);
        $this->codec->encode(new stdClass());
    }

    public function testEncodingObjectWithoutIdentifierFails(): void
    {
        $this->expectException(MissingIdentifier::class);
        $this->codec->encode(new Author());
    }

    public function testEncodingObjectWithNullIdentifierFails(): void
    {
        $this->expectException(MissingIdentifier::class);
        $this->createCodec(NullableIdentifier::class)->encode(new NullableIdentifier());
    }

    public function testClassesWithoutIdentifierCannotBeReferenced(): void
    {
        $this->expectException(NotReferenceable::class);
        $this->createCodec(DocumentWithoutId::class)->canDecode(1);
    }

    public function testTheTargetStoreHasToHoldTheClass(): void
    {
        $registry = new MetadataRegistry();
        $registry->addStore(new StoreMetadata('authors', NullableIdentifier::class, new MongoDBFormat()));

        $this->expectException(StoreClassMismatch::class);
        (new ReferenceCodec(new ReferenceType(Author::class, 'authors'), new MongoDBFormat(), $registry))->decode(5);
    }

    /** @param class-string $className */
    private function createCodec(string $className, ?ReferenceResolver $resolver = null): ReferenceCodec
    {
        $registry = new MetadataRegistry(referenceResolver: $resolver ?? new UnresolvableReferenceResolver());
        $registry->addStore(new StoreMetadata('authors', $className, new MongoDBFormat()));

        return new ReferenceCodec(new ReferenceType($className, 'authors'), new MongoDBFormat(), $registry);
    }
}
