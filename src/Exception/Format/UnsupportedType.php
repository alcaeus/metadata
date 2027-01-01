<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Exception\Format;

use Alcaeus\Metadata\Exception\MetadataException;
use InvalidArgumentException;
use Symfony\Component\TypeInfo\Type;

use function sprintf;

class UnsupportedType extends InvalidArgumentException implements MetadataException
{
    /** @param Type<mixed> $type */
    public static function intersection(Type $type): self
    {
        return new self(sprintf('Intersection types are not supported: "%s".', $type));
    }

    /** @param Type<mixed> $type */
    public static function builtin(Type $type): self
    {
        return new self(sprintf('Type "%s" is not supported.', $type));
    }

    public static function unbackedEnum(string $className): self
    {
        return new self(sprintf('Enum "%s" is not supported as it is not backed.', $className));
    }

    public static function unknownClass(string $className): self
    {
        return new self(sprintf('Class "%s" does not exist.', $className));
    }

    public static function hiddenState(string $className): self
    {
        return new self(sprintf(
            'Class "%s" has no codec and keeps state in non-public properties. Map it, or register a codec for it.',
            $className,
        ));
    }
}
