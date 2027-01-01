<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Attribute;

use Alcaeus\Metadata\FieldMetadata;
use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\Type\ReferenceType;
use Attribute;
use InvalidArgumentException;
use ReflectionProperty;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\TypeIdentifier;

use function class_exists;
use function sprintf;

/** References an object in a store */
#[Attribute(Attribute::TARGET_PROPERTY)]
class Reference extends Field
{
    public function __construct(
        public readonly string $store,
        ?string $fieldName = null,
    ) {
        parent::__construct($fieldName);
    }

    /** @param class-string $className */
    protected function createReferenceType(string $className): ReferenceType
    {
        return new ReferenceType($className, $this->store);
    }

    public function createReferenceMetadata(ReflectionProperty $reflectionProperty, MetadataRegistry $registry): FieldMetadata
    {
        return new FieldMetadata(
            property: $reflectionProperty,
            fieldName: $this->fieldName ?? $reflectionProperty->name,
            type: $this->createType($this->resolveType($reflectionProperty), $reflectionProperty, $registry),
        );
    }

    /**
     * Follows the property type down to the referenced class, keeping nullable and array wrappers
     *
     * @param Type<mixed> $type
     *
     * @return Type<mixed>
     */
    private function createType(Type $type, ReflectionProperty $property, MetadataRegistry $registry): Type
    {
        // NullableType extends UnionType, so it has to be matched first
        if ($type instanceof Type\NullableType) {
            return Type::nullable($this->createType($type->getWrappedType(), $property, $registry));
        }

        if ($type instanceof Type\CollectionType && $type->getWrappedType()->isIdentifiedBy(TypeIdentifier::ARRAY)) {
            $itemType = $this->createType($type->getCollectionValueType(), $property, $registry);

            return $type->isList() ? Type::list($itemType) : Type::array($itemType);
        }

        if ($type instanceof Type\ObjectType) {
            $className = $type->getClassName();
            if (class_exists($className) && $registry->tryGetMetadata($className) !== null) {
                return $this->createReferenceType($className);
            }
        }

        throw new InvalidArgumentException(sprintf(
            'Cannot reference type "%s" of property "%s::$%s": only mapped objects, optionally nullable or in an array, can be referenced.',
            $type,
            $property->class,
            $property->name,
        ));
    }
}
