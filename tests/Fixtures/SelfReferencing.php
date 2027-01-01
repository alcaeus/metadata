<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Fixtures;

use Alcaeus\Metadata\Attribute\Field;
use Alcaeus\Metadata\Attribute\Id;
use Alcaeus\Metadata\Attribute\MappedObject;

#[MappedObject]
class SelfReferencing
{
    #[Id]
    public int $id;

    #[Field]
    public ?SelfReferencing $parent = null;
}
