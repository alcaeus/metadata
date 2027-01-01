<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Format;

use Alcaeus\Metadata\Codec\BoolCodec;
use Alcaeus\Metadata\Codec\Codec;
use Alcaeus\Metadata\Codec\EnumCodec;
use Alcaeus\Metadata\Codec\FloatCodec;
use Alcaeus\Metadata\Codec\IntCodec;
use Alcaeus\Metadata\Codec\ListCodec;
use Alcaeus\Metadata\Codec\LooseCodec;
use Alcaeus\Metadata\Codec\MapCodec;
use Alcaeus\Metadata\Codec\MixedCodec;
use Alcaeus\Metadata\Codec\NullableCodec;
use Alcaeus\Metadata\Codec\PlainObjectCodec;
use Alcaeus\Metadata\Codec\ReferenceCodec;
use Alcaeus\Metadata\Codec\StringCodec;
use Alcaeus\Metadata\Codec\StringUuidCodec;
use Alcaeus\Metadata\Codec\UnionCodec;
use Alcaeus\Metadata\Exception\Format\UnsupportedType;
use Alcaeus\Metadata\MetadataRegistry;
use Alcaeus\Metadata\ObjectMetadata;
use Alcaeus\Metadata\Type\ReferenceType;
use BackedEnum;
use DateTimeImmutable;
use DateTimeInterface;
use ReflectionClass;
use ReflectionEnum;
use ReflectionProperty;
use stdClass;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\TypeIdentifier;
use Symfony\Component\Uid\Uuid;

use function array_map;
use function class_exists;
use function enum_exists;
use function is_a;
use function usort;

/** Picks codecs for the types that all formats share, and leaves the rest to the format */
abstract class BaseFormat implements Format
{
    /** @var array<class-string, Codec> */
    private array $codecs = [];

    /**
     * Uses the codec for all values of the class
     *
     * @param class-string  $className
     */
    final public function register(string $className, Codec $codec): void
    {
        $this->codecs[$className] = $codec;
    }

    /** @param Type<mixed> $type */
    public function codecFor(Type $type, MetadataRegistry $registry): Codec
    {
        return match (true) {
            // NullableType extends UnionType, and ReferenceType extends ObjectType, so they have to be matched first
            $type instanceof Type\NullableType => new NullableCodec($this->codecFor($type->getWrappedType(), $registry)),
            $type instanceof Type\UnionType => $this->unionCodec($type, $registry),
            $type instanceof Type\IntersectionType => throw UnsupportedType::intersection($type),
            $type instanceof ReferenceType => $this->referenceCodec($type, $registry),
            $type instanceof Type\ObjectType => $this->objectTypeCodec($type, $registry),
            $type instanceof Type\BuiltinType => $this->builtinCodec($type, $registry),
            $type instanceof Type\CollectionType => $this->collectionCodec($type, $registry),
            default => new MixedCodec(),
        };
    }

    protected function boolCodec(): LooseCodec
    {
        return new BoolCodec();
    }

    protected function intCodec(): LooseCodec
    {
        return new IntCodec();
    }

    protected function floatCodec(): LooseCodec
    {
        return new FloatCodec();
    }

    protected function stringCodec(): LooseCodec
    {
        return new StringCodec();
    }

    /** @param class-string<DateTimeInterface> $className Never the interface itself */
    abstract protected function dateTimeCodec(string $className): Codec;

    protected function listCodec(Codec $itemCodec): Codec
    {
        return new ListCodec($itemCodec);
    }

    protected function mapCodec(Codec $itemCodec): Codec
    {
        return new MapCodec($itemCodec);
    }

    /** @param ObjectMetadata<object> $metadata */
    abstract protected function mappedObjectCodec(ObjectMetadata $metadata, MetadataRegistry $registry): Codec;

    /** @param class-string<Uuid> $className */
    protected function uuidCodec(string $className): Codec
    {
        return new StringUuidCodec($className);
    }

    /** @param class-string $className */
    protected function plainObjectCodec(string $className): Codec
    {
        return new PlainObjectCodec($className);
    }

    protected function referenceCodec(ReferenceType $type, MetadataRegistry $registry): Codec
    {
        return new ReferenceCodec($type, $this, $registry);
    }

    /** @param Type\BuiltinType<TypeIdentifier> $type */
    private function builtinCodec(Type\BuiltinType $type, MetadataRegistry $registry): Codec
    {
        return match ($type->getTypeIdentifier()) {
            TypeIdentifier::ARRAY => $this->mapCodec(new MixedCodec()),
            TypeIdentifier::OBJECT => $this->plainObjectCodec(stdClass::class),
            TypeIdentifier::BOOL => $this->boolCodec(),
            TypeIdentifier::FLOAT => $this->floatCodec(),
            TypeIdentifier::INT => $this->intCodec(),
            TypeIdentifier::STRING => $this->stringCodec(),
            TypeIdentifier::NULL, TypeIdentifier::MIXED => new MixedCodec(),
            default => throw UnsupportedType::builtin($type),
        };
    }

    /** @param Type\CollectionType<*> $type */
    private function collectionCodec(Type\CollectionType $type, MetadataRegistry $registry): Codec
    {
        $itemCodec = $this->codecFor($type->getCollectionValueType(), $registry);

        return $type->isList() ? $this->listCodec($itemCodec) : $this->mapCodec($itemCodec);
    }

    /** @param Type\ObjectType<object> $type */
    private function objectTypeCodec(Type\ObjectType $type, MetadataRegistry $registry): Codec
    {
        $className = $type->getClassName();

        if (isset($this->codecs[$className])) {
            return $this->codecs[$className];
        }

        // An interface can't be instantiated, so decode to the immutable implementation
        if ($className === DateTimeInterface::class) {
            return $this->dateTimeCodec(DateTimeImmutable::class);
        }

        if (is_a($className, DateTimeInterface::class, true)) {
            return $this->dateTimeCodec($className);
        }

        if (enum_exists($className)) {
            if (! is_a($className, BackedEnum::class, true)) {
                throw UnsupportedType::unbackedEnum($className);
            }

            return new EnumCodec(
                $className,
                (string) new ReflectionEnum($className)->getBackingType() === 'int' ? $this->intCodec() : $this->stringCodec(),
            );
        }

        if (! class_exists($className)) {
            throw UnsupportedType::unknownClass($className);
        }

        if (is_a($className, Uuid::class, true)) {
            return $this->uuidCodec($className);
        }

        $metadata = $registry->tryGetMetadata($className);
        if ($metadata !== null) {
            return $this->mappedObjectCodec($metadata, $registry);
        }

        // Only public properties are stored, so any other state would be lost
        if (! $this->hasOnlyPublicState(new ReflectionClass($className))) {
            throw UnsupportedType::hiddenState($className);
        }

        return $this->plainObjectCodec($className);
    }

    /** @param ReflectionClass<object> $class */
    private function hasOnlyPublicState(ReflectionClass $class): bool
    {
        if ($class->name === stdClass::class) {
            return true;
        }

        // Internal classes keep their state out of reach of reflection
        if ($class->isInternal()) {
            return false;
        }

        foreach ($class->getProperties(ReflectionProperty::IS_PRIVATE | ReflectionProperty::IS_PROTECTED) as $property) {
            if (! $property->isStatic()) {
                return false;
            }
        }

        $parent = $class->getParentClass();

        return $parent === false || $this->hasOnlyPublicState($parent);
    }

    /** @param Type\UnionType<Type<mixed>> $type */
    private function unionCodec(Type\UnionType $type, MetadataRegistry $registry): Codec
    {
        $codecs = array_map(
            fn (Type $innerType) => $this->codecFor($innerType, $registry),
            $type->getTypes(),
        );

        // The first codec that supports a value is used: an enum is more specific than its backing type, and floats
        // also support integers
        $priority = static fn (Codec $codec) => match (true) {
            $codec instanceof EnumCodec => 0,
            $codec instanceof FloatCodec => 2,
            default => 1,
        };
        usort($codecs, static fn (Codec $a, Codec $b) => $priority($a) <=> $priority($b));

        return new UnionCodec(...$codecs);
    }
}
