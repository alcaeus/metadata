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
use function class_exists;
use function enum_exists;
use function interface_exists;
use function is_a;
use function is_subclass_of;
use function sprintf;
use function usort;

final class TypeGuesser
{
    /** @return Type<*, *> */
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

    /**
     * @param TypeInfo\BuiltinType<TypeIdentifier> $type
     *
     * @return Type<*, *>
     */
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

    /**
     * @param TypeInfo\CollectionType<*> $type
     *
     * @return Type<*, *>
     */
    private static function createCollectionType(TypeInfo\CollectionType $type, DocumentMetadataStore $store): Type
    {
        $nestedType = static::guessType($type->getCollectionValueType(), $store);

        return $type->isList()
            ? new PackedArray($nestedType)
            : new Hash($nestedType);
    }

    /**
     * @param TypeInfo\ObjectType<class-string> $type
     *
     * @return Type<*, *>
     */
    private static function createObjectType(TypeInfo\ObjectType $type, DocumentMetadataStore $store): Type
    {
        $className = $type->getClassName();
        if (! class_exists($className) && ! interface_exists($className)) {
            throw new InvalidArgumentException(sprintf('Class "%s" does not exist.', $className));
        }

        // An interface can't be instantiated, so decode to the immutable implementation
        if ($className === DateTimeInterface::class) {
            return new DateTime(DateTimeImmutable::class);
        }

        if (is_a($className, DateTimeImmutable::class, true) || is_a($className, NativeDateTime::class, true)) {
            return new DateTime($className);
        }

        if (is_a($className, BSONObjectId::class, true)) {
            return new ObjectId();
        }

        if (enum_exists($className)) {
            if (! is_subclass_of($className, BackedEnum::class)) {
                throw new InvalidArgumentException(sprintf('Enum "%s" is not supported as it is not backed.', $className));
            }

            return new Enum($className);
        }

        $documentMetadata = $store->tryGetMetadata($className);
        if ($documentMetadata !== null) {
            return new Document($documentMetadata);
        }

        return new ObjectType($className);
    }

    /** @param TypeInfo\UnionType<TypeInfo> $type */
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
