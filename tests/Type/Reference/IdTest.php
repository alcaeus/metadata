<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Tests\Type\Reference;

use Alcaeus\Metadata\CollectionMetadata;
use Alcaeus\Metadata\DocumentMetadataStore;
use Alcaeus\Metadata\Exception\Reference\MissingIdentifier;
use Alcaeus\Metadata\Reference\ReferenceResolver;
use Alcaeus\Metadata\Reference\UnresolvableReferenceResolver;
use Alcaeus\Metadata\Type\Reference\Id;
use Alcaeus\Metadata\Type\Reference\Reference;
use Alcaeus\Tests\Metadata\Fixtures\Author;
use Alcaeus\Tests\Metadata\Fixtures\NullableIdentifier;
use MongoDB\Exception\UnsupportedValueException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use stdClass;

#[CoversClass(Id::class)]
#[CoversClass(Reference::class)]
#[CoversClass(MissingIdentifier::class)]
class IdTest extends TestCase
{
    private Id $type;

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

        $metadata = (new DocumentMetadataStore())->getMetadata(Author::class);

        (new Id(new CollectionMetadata('authors', $metadata), $resolver))->decode('5');
    }

    public function testEncodingDoesNotLoadTheObject(): void
    {
        self::assertSame(5, $this->type->encode($this->type->decode(5)));
    }

    public function testInvalidIdentifierCannotBeDecoded(): void
    {
        self::assertFalse($this->type->canDecode('five'));

        $this->expectException(UnsupportedValueException::class);
        $this->type->decode('five');
    }

    public function testOnlyObjectsOfTheTargetClassCanBeEncoded(): void
    {
        self::assertFalse($this->type->canEncode(new stdClass()));

        $this->expectException(UnsupportedValueException::class);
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
    private function createType(string $className): Id
    {
        $metadata = (new DocumentMetadataStore())->getMetadata($className);

        return new Id(new CollectionMetadata('authors', $metadata), new UnresolvableReferenceResolver());
    }
}
