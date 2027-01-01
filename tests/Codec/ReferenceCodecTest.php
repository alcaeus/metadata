<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Codec;

use Alcaeus\Metadata\Codec\ReferenceCodec;
use Alcaeus\Metadata\Exception\Codec\UnsupportedValue;
use Alcaeus\Metadata\Exception\Reference\MissingIdentifier;
use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\MongoDB\MongoDBFormat;
use Alcaeus\Metadata\Reference\ReferenceResolver;
use Alcaeus\Metadata\Reference\UnresolvableReferenceResolver;
use Alcaeus\Metadata\StoreMetadata;
use Alcaeus\Tests\Metadata\Fixtures\Author;
use Alcaeus\Tests\Metadata\Fixtures\NullableIdentifier;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use stdClass;

#[CoversClass(ReferenceCodec::class)]
#[CoversClass(MissingIdentifier::class)]
class ReferenceCodecTest extends TestCase
{
    private ReferenceCodec $type;

    protected function setUp(): void
    {
        $this->type = $this->createType(Author::class);
    }

    public function testDecodeCreatesUnloadedObject(): void
    {
        $author = $this->type->decode(5);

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

        $this->createType(Author::class, $resolver)->decode('5');
    }

    public function testEncodingDoesNotLoadTheObject(): void
    {
        self::assertSame(5, $this->type->encode($this->type->decode(5)));
    }

    public function testInvalidIdentifierCannotBeDecoded(): void
    {
        self::assertFalse($this->type->canDecode('five'));

        $this->expectException(UnsupportedValue::class);
        $this->type->decode('five');
    }

    public function testOnlyObjectsOfTheTargetClassCanBeEncoded(): void
    {
        self::assertFalse($this->type->canEncode(new stdClass()));

        $this->expectException(UnsupportedValue::class);
        $this->type->encode(new stdClass());
    }

    public function testEncodingObjectWithoutIdentifierFails(): void
    {
        $this->expectException(MissingIdentifier::class);
        $this->type->encode(new Author());
    }

    public function testEncodingObjectWithNullIdentifierFails(): void
    {
        $this->expectException(MissingIdentifier::class);
        $this->createType(NullableIdentifier::class)->encode(new NullableIdentifier());
    }

    /** @param class-string $className */
    private function createType(string $className, ?ReferenceResolver $resolver = null): ReferenceCodec
    {
        $registry = new MetadataRegistry(referenceResolver: $resolver ?? new UnresolvableReferenceResolver());

        return new ReferenceCodec(
            new StoreMetadata('authors', $registry->getMetadata($className)),
            new MongoDBFormat(),
            $registry,
        );
    }
}
