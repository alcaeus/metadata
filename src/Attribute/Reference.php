<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Attribute;

use Alcaeus\Metadata\CollectionMetadata;
use Alcaeus\Metadata\DocumentMetadataStore;
use Alcaeus\Metadata\FieldMetadata;
use Alcaeus\Metadata\Reference\ReferenceResolver;
use Alcaeus\Metadata\Type\Hash;
use Alcaeus\Metadata\Type\Nullable;
use Alcaeus\Metadata\Type\PackedArray;
use Alcaeus\Metadata\Type\Reference\Reference as ReferenceType;
use Alcaeus\Metadata\Type\Type;
use InvalidArgumentException;
use ReflectionProperty;
use Symfony\Component\TypeInfo\Type as TypeInfo;
use Symfony\Component\TypeInfo\TypeIdentifier;

use function sprintf;

abstract class Reference extends Field
{
    public function __construct(
        public readonly string $collection,
        ?string $fieldName = null,
    ) {
        parent::__construct($fieldName);
    }

    /**
     * @param CollectionMetadata<object> $collection
     *
     * @return ReferenceType<*, object>
     */
    abstract protected function createReferenceType(CollectionMetadata $collection, ReferenceResolver $resolver): ReferenceType;

    /** @return FieldMetadata<Type<*, *>> */
    public function createMetadata(ReflectionProperty $reflectionProperty, DocumentMetadataStore $store): FieldMetadata
    {
        return new FieldMetadata(
            property: $reflectionProperty,
            fieldName: $this->fieldName ?? $reflectionProperty->name,
            type: $this->createType($this->getTypeResolver()->resolve($reflectionProperty), $reflectionProperty, $store),
        );
    }

    /**
     * Follows the property type down to the referenced class, keeping nullable and array wrappers
     *
     * @return Type<*, *>
     */
    private function createType(TypeInfo $type, ReflectionProperty $property, DocumentMetadataStore $store): Type
    {
        // NullableType extends UnionType, so it has to be matched first
        if ($type instanceof TypeInfo\NullableType) {
            return new Nullable($this->createType($type->getWrappedType(), $property, $store));
        }

        if ($type instanceof TypeInfo\CollectionType && $type->getWrappedType()->isIdentifiedBy(TypeIdentifier::ARRAY)) {
            $itemType = $this->createType($type->getCollectionValueType(), $property, $store);

            return $type->isList() ? new PackedArray($itemType) : new Hash($itemType);
        }

        if ($type instanceof TypeInfo\ObjectType) {
            /** @var class-string $className */
            $className = $type->getClassName();
            $metadata = $store->tryGetMetadata($className);
            if ($metadata !== null) {
                return $this->createReferenceType(new CollectionMetadata($this->collection, $metadata), $store->referenceResolver);
            }
        }

        throw new InvalidArgumentException(sprintf(
            'Cannot reference type "%s" of property "%s::$%s": only mapped documents, optionally nullable or in an array, can be referenced.',
            $type,
            $property->class,
            $property->name,
        ));
    }
}
