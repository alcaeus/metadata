<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Tests\Attribute;

use Alcaeus\Metadata\Attribute\DbReference;
use Alcaeus\Metadata\Attribute\IdReference;
use Alcaeus\Metadata\Attribute\MappedObject;
use Alcaeus\Metadata\Attribute\Reference;
use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\MongoDB\DbReferenceType;
use Alcaeus\Metadata\Type\ReferenceType;
use Alcaeus\Tests\Metadata\Fixtures\Author;
use Alcaeus\Tests\Metadata\Fixtures\ObjectCollectionReference;
use Alcaeus\Tests\Metadata\Fixtures\Post;
use Alcaeus\Tests\Metadata\Fixtures\ScalarReference;
use Alcaeus\Tests\Metadata\Fixtures\UnionReference;
use Alcaeus\Tests\Metadata\Fixtures\UnmappedReference;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\TypeInfo\Type;

#[CoversClass(Reference::class)]
#[CoversClass(MappedObject::class)]
#[CoversClass(ReferenceType::class)]
#[CoversClass(IdReference::class)]
#[CoversClass(DbReference::class)]
class ReferenceTest extends TestCase
{
    public function testReferenceTypesFollowThePropertyType(): void
    {
        $fields = (new MetadataRegistry())->getMetadata(Post::class)->fields;

        $idReference = new ReferenceType(Author::class, 'authors');
        $dbReference = new DbReferenceType(Author::class, 'authors');

        self::assertEquals($idReference, $fields['author']->type);
        self::assertSame('approvedBy', $fields['approver']->fieldName);
        self::assertEquals(Type::nullable(new DbReferenceType(Author::class, 'admins')), $fields['approver']->type);
        self::assertEquals(Type::list($idReference), $fields['reviewers']->type);
        self::assertEquals(Type::nullable(Type::array(Type::nullable($dbReference))), $fields['roles']->type);
    }

    /** @param class-string $className */
    #[DataProvider('provideInvalidReferences')]
    public function testUnsupportedPropertyTypes(string $className): void
    {
        $metadata = (new MetadataRegistry())->getMetadata($className);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('can be referenced');

        $metadata->fields;
    }

    /** @return iterable<string, array{class-string}> */
    public static function provideInvalidReferences(): iterable
    {
        yield 'scalar' => [ScalarReference::class];
        yield 'unmapped class' => [UnmappedReference::class];
        yield 'union' => [UnionReference::class];
        yield 'collection object' => [ObjectCollectionReference::class];
    }
}
