<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type;

use Alcaeus\Metadata\DocumentMetadataStore;
use BackedEnum;
use DateTime as NativeDateTime;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;
use MongoDB\BSON\ObjectId as BSONObjectId;
use Symfony\Component\TypeInfo\Type as TypeInfo;
use Symfony\Component\TypeInfo\TypeIdentifier;

use function array_map;
use function enum_exists;
use function is_subclass_of;
use function sprintf;
use function usort;

final class TypeGuesser
{
    public static function guessType(TypeInfo $type, DocumentMetadataStore $store): Type
    {
        return match (true) {
            // NullableType extends UnionType, so it has to be matched first
            $type instanceof TypeInfo\NullableType => new Nullable(static::guessType($type->getWrappedType(), $store)),
            $type instanceof TypeInfo\UnionType => static::createUnionType($store, $type),
            $type instanceof TypeInfo\IntersectionType =>
                throw new InvalidArgumentException('Intersection types are not supported'),
            $type instanceof TypeInfo\ObjectType => static::createObjectType($type, $store),
            $type instanceof TypeInfo\BuiltinType => static::createBuiltinType($type, $store),
            $type instanceof TypeInfo\CollectionType => static::createCollectionType($type, $store),
            default => new Raw(),
        };
    }

    private static function createBuiltinType(TypeInfo\BuiltinType $type, DocumentMetadataStore $store): Type
    {
        return match ($type->getTypeIdentifier()) {
            TypeIdentifier::ARRAY => new Hash(new Raw()),
            TypeIdentifier::OBJECT => new ObjectType(),
            TypeIdentifier::BOOL => new BoolType(),
            TypeIdentifier::FLOAT => new FloatType(),
            TypeIdentifier::INT => new IntType(),
            TypeIdentifier::STRING => new StringType(),
            TypeIdentifier::NULL => new Raw(),
            TypeIdentifier::MIXED => new Raw(),
            default => throw new InvalidArgumentException(sprintf('Type with identifier "%s" is not supported.', $type->getTypeIdentifier()->value)),
        };
    }

    private static function createCollectionType(TypeInfo\CollectionType $type, DocumentMetadataStore $store): Type
    {
        $nestedType = static::guessType($type->getCollectionValueType(), $store);

        return $type->isList()
            ? new PackedArray($nestedType)
            : new Hash($nestedType);
    }

    private static function createObjectType(TypeInfo\ObjectType $type, DocumentMetadataStore $store): Type
    {
        // An interface can't be instantiated, so decode to the immutable implementation
        if ($type->getClassName() === DateTimeInterface::class) {
            return new DateTime(DateTimeImmutable::class);
        }

        if ($type->isIdentifiedBy(DateTimeImmutable::class) || $type->isIdentifiedBy(NativeDateTime::class)) {
            return new DateTime($type->getClassName());
        }

        if ($type->isIdentifiedBy(BSONObjectId::class)) {
            return new ObjectId();
        }

        if (enum_exists($type->getClassName())) {
            if (! is_subclass_of($type->getClassName(), BackedEnum::class)) {
                throw new InvalidArgumentException(sprintf('Enum "%s" is not supported as it is not backed.', $type->getClassName()));
            }

            return new Enum($type->getClassName());
        }

        $documentMetadata = $store->tryGetMetadata($type->getClassName());
        if ($documentMetadata !== null) {
            return new Document($documentMetadata);
        }

        return new ObjectType($type->getClassName());
    }

    private static function createUnionType(DocumentMetadataStore $store, TypeInfo\UnionType $type): Union
    {
        $types = array_map(
            static fn (TypeInfo $innerType) => static::guessType($innerType, $store),
            $type->getTypes(),
        );

        // Union uses the first type that supports a value: an enum is more specific than its backing type, and
        // FloatType also supports integers
        $priority = static fn (Type $type) => match (true) {
            $type instanceof Enum => 0,
            $type instanceof FloatType => 2,
            default => 1,
        };
        usort($types, static fn (Type $a, Type $b) => $priority($a) <=> $priority($b));

        return new Union(...$types);
    }
}
