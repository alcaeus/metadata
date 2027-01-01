<?php

declare(strict_types=1);

namespace Alcaeus\Metadata\Type;

use Symfony\Component\TypeInfo\Type\ObjectType;

/**
 * Describes a link to an object in a store
 *
 * @template-extends ObjectType<class-string>
 */
class ReferenceType extends ObjectType
{
    /** @var class-string */
    public readonly string $referencedClass;

    /** @param class-string $className */
    public function __construct(string $className, public readonly string $store)
    {
        parent::__construct($className);

        $this->referencedClass = $className;
    }
}
