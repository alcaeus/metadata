<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Attribute;

use Alcaeus\Metadata\FieldMetadata;
use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\Type\Type;
use Alcaeus\Metadata\Type\TypeGuesser;
use Attribute;
use ReflectionProperty;
use Symfony\Component\TypeInfo\TypeResolver\TypeResolver;

#[Attribute(Attribute::TARGET_PROPERTY)]
class Field
{
    private static TypeResolver $typeResolver;

    /** @param Type<*, *>|null $type */
    public function __construct(
        public readonly ?string $fieldName = null,
        public readonly ?Type $type = null,
    ) {
    }

    /** @return FieldMetadata<Type<*, *>> */
    public function createMetadata(ReflectionProperty $reflectionProperty, MetadataRegistry $registry): FieldMetadata
    {
        return new FieldMetadata(
            property: $reflectionProperty,
            fieldName: $this->fieldName ?? $reflectionProperty->name,
            type: $this->type ?? $this->guessType($reflectionProperty, $registry),
        );
    }

    /** @return Type<*, *> */
    protected function guessType(ReflectionProperty $reflectionProperty, MetadataRegistry $registry): Type
    {
        return TypeGuesser::guessType(
            $this->getTypeResolver()->resolve($reflectionProperty),
            $registry,
        );
    }

    protected function getTypeResolver(): TypeResolver
    {
        return self::$typeResolver ??= TypeResolver::create();
    }
}
