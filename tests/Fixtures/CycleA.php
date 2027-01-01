<?php

declare(strict_types=1);

namespace Alcaeus\Tests\Metadata\Fixtures;

use Alcaeus\Metadata\Attribute\Field;
use Alcaeus\Metadata\Attribute\Id;
use Alcaeus\Metadata\Attribute\MappedObject;

#[MappedObject]
class CycleA
{
    #[Id]
    public int $id;

    #[Field]
    public ?CycleB $b = null;

    /** @var list<CycleB> */
    #[Field]
    public array $others = [];
}
