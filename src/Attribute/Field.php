<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Attribute;

use Alcaeus\Metadata\FieldMetadata;
use Attribute;
use ReflectionProperty;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\TypeContext\TypeContextFactory;
use Symfony\Component\TypeInfo\TypeResolver\StringTypeResolver;
use Symfony\Component\TypeInfo\TypeResolver\TypeResolver;

use function is_string;

#[Attribute(Attribute::TARGET_PROPERTY)]
class Field
{
    private static TypeResolver $typeResolver;

    /** @param Type<mixed>|string|null $type Replaces the type of the property, e.g. "list<string>" */
    public function __construct(
        public readonly ?string $fieldName = null,
        public readonly Type|string|null $type = null,
    ) {
    }

    public function createMetadata(ReflectionProperty $reflectionProperty): FieldMetadata
    {
        return new FieldMetadata(
            property: $reflectionProperty,
            fieldName: $this->fieldName ?? $reflectionProperty->name,
            type: $this->resolveType($reflectionProperty),
        );
    }

    /** @return Type<mixed> */
    protected function resolveType(ReflectionProperty $reflectionProperty): Type
    {
        if (is_string($this->type)) {
            return new StringTypeResolver()->resolve(
                $this->type,
                new TypeContextFactory()->createFromReflection($reflectionProperty),
            );
        }

        return $this->type ?? $this->getTypeResolver()->resolve($reflectionProperty);
    }

    protected function getTypeResolver(): TypeResolver
    {
        return self::$typeResolver ??= TypeResolver::create();
    }
}
